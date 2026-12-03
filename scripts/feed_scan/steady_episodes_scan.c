// Steady-state episode scan for one system: the hot loop of
// steady_episodes_fleet.php, in C. Called by steady_episodes_fleet_c.php, which
// does the system list, feed lookups and database writes and passes in every
// detection parameter, so the thresholds are defined only in the PHP.
//
// The logic follows scan_system_episodes() in steady_episodes_fleet.php step
// for step (same block reads, gap fill, running sums, line fits and episode
// tests, same order of arithmetic), so it gives the same episodes to the last
// bit. A change to the detection logic there must be made here too.
//
// Build: gcc -O2 -o steady_episodes_scan steady_episodes_scan.c -lm
//
// Usage: steady_episodes_scan <phpfina_dir> <start_time> <npoints> <params> <feed> [<feed> ...]
//   start_time  scan window start (unix time), npoints  10s samples to scan
//   params      window,noise_max,slope_max,power_slope_max,min_elec,fill_max_s,block_size,max_episodes
//   feed        key:feedid:interval:feed_start_time:feed_npoints (from getmeta)
//
// Output on stdout, one line per episode and a final summary line:
//   E,start_time,end_time,duration,<mean of each feed, in argument order>,flowT_stdev,flowT_slope,dT,cop
//   S,scanned,total_stable,rejected_slope,rejected_power
// NAN values are written as empty fields. Progress dots (one per 30 days) go to
// stderr. Exit code 0 on success, 1 with a message on stderr on failure.

#include <stdio.h>
#include <stdlib.h>
#include <stdint.h>
#include <string.h>
#include <math.h>
#include <fcntl.h>
#include <unistd.h>

#define MAXF 16

typedef struct {
    char key[32];
    int fd;
    int64_t interval, start_time, npoints;
} Feed;

typedef struct {
    int64_t start_i, last_i, start_g;
    double start_sum[MAXF], end_sum[MAXF], start_sumxy[MAXF], end_sumxy[MAXF];
    int64_t start_n[MAXF], end_n[MAXF];
    double start_sumsq, end_sumsq;
} Ep;

// Detection parameters (from the PHP)
static int64_t WINDOW, BLOCK_SIZE, MAX_EPISODES;
static double NOISE_MAX, SLOPE_MAX, POWER_SLOPE_MAX, MIN_ELEC, FILL_MAX_S;

static Feed feeds[MAXF];
static int F, KE = -1, KF = -1, KH = -1, KR = -1;
static int64_t latest_start_time;

static Ep ep;
static int ep_open = 0;
static int64_t n_episodes = 0, total_stable = 0, rejected_slope = 0, rejected_power = 0;

static void die(const char *msg) { fprintf(stderr, "steady_episodes_scan: %s\n", msg); exit(1); }

static void print_num(double v)
{
    if (v == v) printf(",%.17g", v);
    else printf(",");
}

// load_block() from phpfina_reader.php: n 10s samples from t0, feeds at other
// intervals resampled by repetition; NAN before the feed start and past its end.
static float *native = NULL;
static int64_t native_cap = 0;

static void load_block(Feed *m, int64_t t0, int64_t n, double *out)
{
    int64_t iv = m->interval;
    int64_t p0 = (t0 - m->start_time) / iv;   // C division truncates, as PHP intdiv
    int64_t p1 = ((t0 + (n - 1) * 10) - m->start_time) / iv;
    if (p0 < 0) p0 = 0;
    if (p1 >= m->npoints) p1 = m->npoints - 1;

    int64_t got = 0;
    if (p1 >= p0) {
        int64_t want = p1 - p0 + 1;
        if (want > native_cap) {
            native = realloc(native, sizeof(float) * want);
            if (!native) die("out of memory");
            native_cap = want;
        }
        ssize_t r = pread(m->fd, native, want * 4, p0 * 4);
        got = r > 0 ? r / 4 : 0;
    }

    if (iv == 10 && (t0 - m->start_time) % 10 == 0 && t0 >= m->start_time) {
        for (int64_t j = 0; j < n; j++) out[j] = j < got ? (double) native[j] : NAN;
        return;
    }
    for (int64_t j = 0; j < n; j++) {
        int64_t t = t0 + j * 10;
        if (t < m->start_time) { out[j] = NAN; continue; }
        int64_t idx = (t - m->start_time) / iv - p0;
        out[j] = (idx >= 0 && idx < got) ? (double) native[idx] : NAN;
    }
}

// fill_nulls() from phpfina_reader.php: forward-fill gaps shorter than
// FILL_MAX_S with the last valid value. State carries across blocks; a gap that
// spans a block boundary only has its current-block part filled.
typedef struct { int64_t gap; double value; } FillState;

static void fill_nulls(double *data, int64_t n, FillState *s)
{
    for (int64_t j = 0; j < n; j++) {
        if (data[j] == data[j]) {
            if (s->gap > 0 && (s->gap + 1) * 10 < FILL_MAX_S && s->value == s->value) {
                int64_t fill_start = j - s->gap;
                if (fill_start < 0) fill_start = 0;
                for (int64_t k = fill_start; k < j; k++) data[k] = s->value;
            }
            s->value = data[j];
            s->gap = 0;
        } else {
            s->gap++;
        }
    }
}

// Slope of feed f over the open episode (per sample): least squares fit against
// sample index, x shifted to run 0..n-1 within the episode. Requires the feed
// to have no gaps in the episode.
static double episode_slope(int f, int64_t n, int64_t sum_x, int64_t den)
{
    double sum_y = ep.end_sum[f] - ep.start_sum[f];
    double sum_xy = (ep.end_sumxy[f] - ep.start_sumxy[f]) - ep.start_g * sum_y;
    return den > 0 ? (n * sum_xy - sum_x * sum_y) / (double) den : 0.0;
}

// Close the open episode: means, flowT stdev, slopes, then the whole-episode
// slope and power ramp tests. Prints the episode if it passes.
static void close_episode(void)
{
    int64_t n_samples = ep.last_i - ep.start_i + 1;
    int64_t start_time = latest_start_time + ep.start_i * 10;
    int64_t end_time = latest_start_time + ep.last_i * 10 + 10;
    int64_t duration = n_samples * 10;

    double mean[MAXF];
    for (int f = 0; f < F; f++) {
        int64_t nn = ep.end_n[f] - ep.start_n[f];
        mean[f] = nn > 0 ? (ep.end_sum[f] - ep.start_sum[f]) / nn : NAN;
    }

    int64_t nf = ep.end_n[KF] - ep.start_n[KF];
    double var = (ep.end_sumsq - ep.start_sumsq) / nf - mean[KF] * mean[KF];
    double flowT_stdev = var > 0 ? sqrt(var) : 0.0;

    // integer closed forms, exact as in PHP
    int64_t n = n_samples;
    int64_t sum_x = n * (n - 1) / 2;
    int64_t sum_x2 = (n - 1) * n * (2 * n - 1) / 6;
    int64_t den = n * sum_x2 - sum_x * sum_x;
    double flowT_slope = episode_slope(KF, n, sum_x, den) * 360.0;

    double elec_slope = mean[KE] > 0 ? episode_slope(KE, n, sum_x, den) * 360.0 / mean[KE] * 100.0 : 0.0;
    double heat_slope = 0.0;
    if (KH >= 0 && (ep.end_n[KH] - ep.start_n[KH]) == n && mean[KH] > 0) {
        heat_slope = episode_slope(KH, n, sum_x, den) * 360.0 / mean[KH] * 100.0;
    }

    double dT = KR >= 0 ? mean[KF] - mean[KR] : NAN;
    double cop = (KH >= 0 && mean[KE] > 0) ? mean[KH] / mean[KE] : NAN;
    ep_open = 0;

    if (fabs(flowT_slope) > SLOPE_MAX) { rejected_slope++; return; }
    if (fabs(elec_slope) > POWER_SLOPE_MAX || fabs(heat_slope) > POWER_SLOPE_MAX) { rejected_power++; return; }

    printf("E,%lld,%lld,%lld", (long long) start_time, (long long) end_time, (long long) duration);
    for (int f = 0; f < F; f++) print_num(mean[f]);
    print_num(flowT_stdev); print_num(flowT_slope); print_num(dT); print_num(cop);
    printf("\n");

    n_episodes++;
    total_stable += duration;
}

int main(int argc, char **argv)
{
    if (argc < 6) die("usage: steady_episodes_scan <phpfina_dir> <start_time> <npoints> <params> <feed> ...");
    const char *dir = argv[1];
    latest_start_time = atoll(argv[2]);
    int64_t npoints = atoll(argv[3]);

    double p[8];
    if (sscanf(argv[4], "%lf,%lf,%lf,%lf,%lf,%lf,%lf,%lf", &p[0], &p[1], &p[2], &p[3], &p[4], &p[5], &p[6], &p[7]) != 8)
        die("params must be window,noise_max,slope_max,power_slope_max,min_elec,fill_max_s,block_size,max_episodes");
    WINDOW = (int64_t) p[0]; NOISE_MAX = p[1]; SLOPE_MAX = p[2]; POWER_SLOPE_MAX = p[3];
    MIN_ELEC = p[4]; FILL_MAX_S = p[5]; BLOCK_SIZE = (int64_t) p[6]; MAX_EPISODES = (int64_t) p[7];
    if (WINDOW < 2 || BLOCK_SIZE < 1 || npoints < 1) die("bad window, block size or npoints");

    for (int a = 5; a < argc; a++) {
        if (F >= MAXF) die("too many feeds");
        Feed *m = &feeds[F];
        long long id, iv, st, np;
        char key[32];
        if (sscanf(argv[a], "%31[^:]:%lld:%lld:%lld:%lld", key, &id, &iv, &st, &np) != 5 || iv <= 0)
            die("feed must be key:feedid:interval:start_time:npoints");
        snprintf(m->key, sizeof m->key, "%s", key);
        m->interval = iv; m->start_time = st; m->npoints = np;
        char path[1024];
        snprintf(path, sizeof path, "%s%lld.dat", dir, id);
        m->fd = open(path, O_RDONLY);
        if (m->fd < 0) { fprintf(stderr, "steady_episodes_scan: cannot open %s\n", path); return 1; }
        if (!strcmp(key, "heatpump_elec")) KE = F;
        if (!strcmp(key, "heatpump_flowT")) KF = F;
        if (!strcmp(key, "heatpump_heat")) KH = F;
        if (!strcmp(key, "heatpump_returnT")) KR = F;
        F++;
    }
    if (KE < 0 || KF < 0) die("heatpump_elec and heatpump_flowT feeds required");

    double *data[MAXF];
    for (int f = 0; f < F; f++) {
        data[f] = malloc(sizeof(double) * BLOCK_SIZE);
        if (!data[f]) die("out of memory");
    }

    // window line fit constants, x = 0..WINDOW-1 within the window
    double var_max = NOISE_MAX * NOISE_MAX;
    int64_t wsx = WINDOW * (WINDOW - 1) / 2;
    int64_t wsxx = (WINDOW - 1) * WINDOW * (2 * WINDOW - 1) / 6;
    int64_t wden = WINDOW * wsxx - wsx * wsx;
    double wvar_x = (double) wsxx / WINDOW - ((double) wsx / WINDOW) * ((double) wsx / WINDOW);
    double wslope_max = SLOPE_MAX / 360.0;
    double pslope_max = POWER_SLOPE_MAX / 100.0 / 360.0;

    // ring buffer of the last WINDOW good samples per feed, window and run totals
    double *ring[MAXF];
    for (int f = 0; f < F; f++) {
        ring[f] = malloc(sizeof(double) * WINDOW);
        if (!ring[f]) die("out of memory");
        for (int64_t w = 0; w < WINDOW; w++) ring[f][w] = NAN;
    }
    double win_sum[MAXF] = {0}, run_sum[MAXF] = {0}, win_sumxy[MAXF] = {0}, run_sumxy[MAXF] = {0};
    int64_t win_n[MAXF] = {0}, run_n[MAXF] = {0};
    double win_sumsq = 0.0, run_sumsq = 0.0;
    int64_t run_len = 0;

    FillState fill_state[MAXF];
    for (int f = 0; f < F; f++) { fill_state[f].gap = 0; fill_state[f].value = NAN; }

    int64_t i = 0;
    while (i < npoints) {
        int64_t block_n = npoints - i < BLOCK_SIZE ? npoints - i : BLOCK_SIZE;
        int64_t block_t0 = latest_start_time + i * 10;
        for (int f = 0; f < F; f++) {
            load_block(&feeds[f], block_t0, block_n, data[f]);
            fill_nulls(data[f], block_n, &fill_state[f]);
        }

        for (int64_t j = 0; j < block_n; j++, i++) {
            double elec = data[KE][j];
            double flowT = data[KF][j];
            double heat = KH >= 0 ? data[KH][j] : NAN;
            int heat_ok = KH < 0 || heat != heat || heat > 0;

            if (flowT == flowT && elec > MIN_ELEC && heat_ok) {
                int64_t pos = run_len % WINDOW;
                int full = run_len >= WINDOW;

                if (full) {
                    double old = ring[KF][pos];
                    win_sumsq -= old * old;
                }
                win_sumsq += flowT * flowT;
                run_sumsq += flowT * flowT;

                for (int f = 0; f < F; f++) {
                    if (full) {
                        double old = ring[f][pos];
                        if (old == old) {
                            win_sum[f] -= old; win_n[f]--;
                            win_sumxy[f] -= (run_len - WINDOW) * old;
                        }
                    }
                    double v = data[f][j];
                    ring[f][pos] = v;
                    if (v == v) {
                        win_sum[f] += v; win_n[f]++;
                        run_sum[f] += v; run_n[f]++;
                        win_sumxy[f] += run_len * v;
                        run_sumxy[f] += run_len * v;
                    }
                }
                run_len++;

                if (run_len >= WINDOW) {
                    // line fit to flowT over the window: slope b and residual variance
                    int64_t g0 = run_len - WINDOW;
                    double sy = win_sum[KF];
                    double sxy = win_sumxy[KF] - g0 * sy;
                    double mean = sy / WINDOW;
                    double var = win_sumsq / WINDOW - mean * mean;
                    double b = (WINDOW * sxy - wsx * sy) / (double) wden;
                    double res_var = var - b * b * wvar_x;
                    int stable = res_var < var_max && fabs(b) < wslope_max;

                    // elec and heat must not ramp (heat only if the window has no gaps)
                    if (stable) {
                        sy = win_sum[KE];
                        b = (WINDOW * (win_sumxy[KE] - g0 * sy) - wsx * sy) / (double) wden;
                        stable = fabs(b) < pslope_max * sy / WINDOW;
                    }
                    if (stable && KH >= 0 && win_n[KH] == WINDOW) {
                        sy = win_sum[KH];
                        b = (WINDOW * (win_sumxy[KH] - g0 * sy) - wsx * sy) / (double) wden;
                        stable = fabs(b) < pslope_max * sy / WINDOW;
                    }

                    if (stable) {
                        if (ep_open && (i - ep.last_i) < WINDOW) {
                            // overlaps / nearly adjacent to the open episode: extend it
                            ep.last_i = i;
                            memcpy(ep.end_sum, run_sum, sizeof run_sum);
                            memcpy(ep.end_n, run_n, sizeof run_n);
                            ep.end_sumsq = run_sumsq;
                            memcpy(ep.end_sumxy, run_sumxy, sizeof run_sumxy);
                        } else {
                            if (ep_open) close_episode();
                            // run totals minus window totals = totals at the window start
                            for (int f = 0; f < F; f++) {
                                ep.start_sum[f] = run_sum[f] - win_sum[f];
                                ep.start_n[f] = run_n[f] - win_n[f];
                                ep.start_sumxy[f] = run_sumxy[f] - win_sumxy[f];
                            }
                            ep.start_i = i - (WINDOW - 1);
                            ep.last_i = i;
                            ep.start_g = run_len - WINDOW;
                            ep.start_sumsq = run_sumsq - win_sumsq;
                            memcpy(ep.end_sum, run_sum, sizeof run_sum);
                            memcpy(ep.end_n, run_n, sizeof run_n);
                            ep.end_sumsq = run_sumsq;
                            memcpy(ep.end_sumxy, run_sumxy, sizeof run_sumxy);
                            ep_open = 1;
                        }
                    } else if (ep_open && (i - ep.last_i) >= WINDOW) {
                        close_episode();
                    }
                }
            } else {
                // run broken: close any open episode and reset all rolling state
                if (ep_open) close_episode();
                if (run_len > 0) {
                    run_len = 0;
                    run_sumsq = 0.0; win_sumsq = 0.0;
                    for (int f = 0; f < F; f++) {
                        run_sum[f] = 0.0; run_n[f] = 0;
                        win_sum[f] = 0.0; win_n[f] = 0;
                        run_sumxy[f] = 0.0; win_sumxy[f] = 0.0;
                    }
                }
            }

            if (MAX_EPISODES > 0 && n_episodes >= MAX_EPISODES) goto done;

            if (i % 259200 == 0) { fputc('.', stderr); fflush(stderr); }
        }
    }
    // close any episode still open at the end (unless stopped at the test limit)
    if (ep_open && (MAX_EPISODES == 0 || n_episodes < MAX_EPISODES)) close_episode();
done:
    printf("S,%lld,%lld,%lld,%lld\n", (long long) i, (long long) total_stable,
        (long long) rejected_slope, (long long) rejected_power);

    for (int f = 0; f < F; f++) close(feeds[f].fd);
    return 0;
}
