// The per-sample work of the myheatpump app's daily stats, in C. A fast path for
// get_heatpump_stats() (emoncms Modules/app/apps/OpenEnergyMonitor/myheatpump/
// myheatpump_process.php), used by daily_processor.php for apps whose sample
// feeds are all PHPFina. About 15x faster than the PHP (6x with PHP JIT).
//
// It covers the feed reads (MyHeatPumpFeedReader::get_day), remove_null_values,
// process_error_data, auto_detect_cooling, process_aux/boiler,
// calculate_window_cops, process_stats, carnot_simulator, process_defrosts,
// process_weighted_average, compressor_starts and the quality counts, and prints
// their raw sums and counts. daily_processor.php does the rounding and builds the
// stats with the same code as those functions. A change to them in the app
// module must be made here too; compare.php checks the two still agree.
//
// PHP null semantics are kept where they change results: a null sample is NAN
// here, null == 0 is true (process_error_data) and null arithmetic is 0.
//
// Build: make (or gcc -O2 -o mhp_daily mhp_daily.c -lm)
//
// stdin (all of it is read before any day is processed):
//   <phpfina_dir>
//   <starting_power> <auto_detect_cooling 0|1>
//   <nfeeds>, then per feed: <key> <feedid> <interval> <start_time>
//   <ndays>, then per day: <start> <end>
// stdout: one JSON object per day, in order. Exit 1 with a message on stderr on error.

#include <stdio.h>
#include <stdlib.h>
#include <stdint.h>
#include <string.h>
#include <math.h>
#include <fcntl.h>
#include <unistd.h>
#include <sys/stat.h>

enum { ELEC, FLOWT, RETURNT, OUTSIDET, ROOMT, HEAT, DHW, ERR, COOLING, IMMERSION, BOILER, NKEYS };
static const char *KEYNAMES[NKEYS] = { "heatpump_elec", "heatpump_flowT", "heatpump_returnT", "heatpump_outsideT",
    "heatpump_roomT", "heatpump_heat", "heatpump_dhw", "heatpump_error", "heatpump_cooling", "immersion_elec", "boiler_heat" };

typedef struct { int on; int fd; int64_t interval, start_time; } Feed;
static Feed feeds[NKEYS];
static double *data[NKEYS];
static float *native; static int64_t native_cap;

static void die(const char *m) { fprintf(stderr, "mhp_daily: %s\n", m); exit(1); }

static void print_num(double v) { if (v == v) printf("%.17g", v); else printf("null"); }

static float *read_native(int fd, int64_t p0, int64_t n, int64_t *got)
{
    if (n > native_cap) { native = realloc(native, sizeof(float) * n); if (!native) die("oom"); native_cap = n; }
    ssize_t r = pread(fd, native, n * 4, p0 * 4);
    *got = r > 0 ? r / 4 : 0;
    return native;
}

static int64_t clamp_pos(double pos, int64_t npoints)
{
    if (pos < 0) return 0;
    if (pos > npoints) return npoints;
    return (int64_t) pos;
}

// MyHeatPumpFeedReader::get_day for a direct PHPFina feed: count samples from start
static void get_day(Feed *f, int64_t start, int64_t interval, int64_t count, double *out)
{
    for (int64_t k = 0; k < count; k++) out[k] = NAN;
    struct stat st;
    if (fstat(f->fd, &st) != 0) return;
    int64_t npoints = st.st_size / 4;
    if (npoints == 0) return;   // PHP falls back to feed->get_data here; not expected for live feeds
    int64_t fi = f->interval, fs = f->start_time, fe = fs + fi * (npoints - 1);

    if (interval <= fi) {
        // read_samples: the value at the start of each slot within the feed
        int64_t k0 = start >= fs ? 0 : (fs - start + interval - 1) / interval;
        int64_t k1 = count - 1;
        int64_t last = start + k1 * interval;
        if (last > fe) {
            if (fe < start) return;
            k1 = (fe - start) / interval;
        }
        if (k0 > k1) return;
        int64_t p0 = (start + k0 * interval - fs) / fi;
        int64_t p1 = (start + k1 * interval - fs) / fi;
        int64_t got;
        float *nat = read_native(f->fd, p0, p1 - p0 + 1, &got);
        for (int64_t k = k0; k <= k1; k++) {
            int64_t idx = (start + k * interval - fs) / fi - p0;
            if (idx < got) { double v = nat[idx]; if (v == v) out[k] = v; }
        }
    } else {
        // read_averages: mean of the non-NaN values in each slot
        int64_t first = clamp_pos(floor((double) (start - fs) / fi), npoints);
        int64_t final = clamp_pos(floor((double) (start + count * interval - fs) / fi), npoints);
        if (final <= first) return;
        int64_t got;
        float *nat = read_native(f->fd, first, final - first, &got);
        for (int64_t k = 0; k < count; k++) {
            int64_t t = start + k * interval;
            int64_t ps = clamp_pos(floor((double) (t - fs) / fi), npoints);
            int64_t pe = clamp_pos(floor((double) (t + interval - fs) / fi), npoints);
            double sum = 0; int64_t n = 0;
            for (int64_t p = ps; p < pe; p++) {
                if (p - first >= got) break;
                double v = nat[p - first];
                if (v == v) { sum += v; n++; }
            }
            if (n > 0) out[k] = 1.0 * sum / n;
        }
    }
}

// remove_null_values: fill a run of nulls with the value before it when the next
// valid value comes less than 900 s after that one; runs at either end are kept
static void remove_null_values(double *d, int64_t n, int64_t interval)
{
    int64_t i = 0;
    while (i < n) {
        if (d[i] == d[i]) { i++; continue; }
        int64_t a = i;
        while (i < n && d[i] != d[i]) i++;
        int64_t b = i - 1;
        if (a > 0 && b + 1 < n && (b + 1 - (a - 1)) * interval < 900) {
            for (int64_t x = a; x <= b; x++) d[x] = d[a - 1];
        }
    }
}

int main(void)
{
    char dir[1024];
    if (scanf("%1023s", dir) != 1) die("no phpfina dir");
    double sp; int auto_cool;
    if (scanf("%lf %d", &sp, &auto_cool) != 2) die("bad starting power line");
    int nf; if (scanf("%d", &nf) != 1) die("bad feed count");
    for (int i = 0; i < nf; i++) {
        char key[64]; long long id, iv, st;
        if (scanf("%63s %lld %lld %lld", key, &id, &iv, &st) != 4) die("bad feed line");
        int k = -1;
        for (int j = 0; j < NKEYS; j++) if (!strcmp(key, KEYNAMES[j])) k = j;
        if (k < 0) die("unknown feed key");
        char path[1200]; snprintf(path, sizeof path, "%s%lld.dat", dir, id);
        feeds[k].fd = open(path, O_RDONLY);
        if (feeds[k].fd < 0) die("cannot open feed");
        feeds[k].on = 1; feeds[k].interval = iv; feeds[k].start_time = st;
    }
    if (!feeds[ELEC].on) die("heatpump_elec required");
    int ndays; if (scanf("%d", &ndays) != 1 || ndays < 0) die("bad day count");
    // read every day first: the caller may write all its input before reading any output
    long long *days = malloc(sizeof(long long) * 2 * (ndays > 0 ? ndays : 1));
    if (!days) die("oom");
    for (int d = 0; d < ndays; d++) if (scanf("%lld %lld", &days[2 * d], &days[2 * d + 1]) != 2) die("bad day line");

    int64_t cap = 0;
    signed char *coolflag = NULL;   // auto detected cooling: 0 false, 1 true, 2 int 0 (cleared)

    for (int day = 0; day < ndays; day++) {
        long long start = days[2 * day], end = days[2 * day + 1];
        int64_t period = end - start;
        int64_t interval = period <= 3600 * 24 * 7 ? 10 : period <= 3600 * 24 * 14 ? 20 : period <= 3600 * 24 * 21 ? 30 : period <= 3600 * 24 * 42 ? 60 : 120;
        int64_t count = ((end - interval) - start) / interval + 1;
        if (count > cap) {
            for (int k = 0; k < NKEYS; k++) { data[k] = realloc(data[k], sizeof(double) * count); if (!data[k]) die("oom"); }
            coolflag = realloc(coolflag, count); cap = count;
        }
        for (int k = 0; k < NKEYS; k++) if (feeds[k].on) {
            get_day(&feeds[k], start, interval, count, data[k]);
            remove_null_values(data[k], count, interval);
        }
        int64_t n = count;
        double *E = data[ELEC], *H = data[HEAT], *F = data[FLOWT], *R = data[RETURNT], *O = data[OUTSIDET], *D = data[DHW];
        int on_heat = feeds[HEAT].on, on_f = feeds[FLOWT].on, on_r = feeds[RETURNT].on, on_o = feeds[OUTSIDET].on, on_d = feeds[DHW].on;
        double ptk = 1.0 * interval / 3600000.0;

        // ---- process_error_data
        int err_null = 0; int64_t err_time = 0; double err_kwh = 0; int err_early = 0;
        if (feeds[ERR].on) {
            for (int64_t z = 0; z < n; z++) {
                if (data[ERR][z] == 1024) {
                    err_time += interval;
                    if (E[z] == E[z]) err_kwh += E[z] * ptk; else err_kwh += 0;
                }
            }
        } else if (!on_heat || !on_f || !on_r) {
            err_early = 1;
        } else {
            int state = 0; int64_t et = 0; double ek = 0;
            for (int64_t z = 0; z < n; z++) {
                double e = E[z];
                double fz = F[z] == F[z] ? F[z] : 0, rz = R[z] == R[z] ? R[z] : 0;
                // null == 0 is true in PHP; null > 30 is false
                if (e == e && e > sp && (H[z] != H[z] || H[z] == 0) && fz - rz > 1.5 && F[z] == F[z] && F[z] > 30) {
                    state = 1;
                    et += interval; err_time += interval;
                    double inc = e * ptk; ek += inc; err_kwh += inc;
                } else {
                    if (state == 1 && et <= 60) { err_time -= et; err_kwh -= ek; }
                    state = 0; et = 0; ek = 0;
                }
            }
        }
        if (!err_early) {
            if (err_time < 120) { err_time = 0; err_kwh = 0; }
            if (err_time == 0) err_null = 1;
        }

        // ---- heatpump_cooling: feed, or auto detected, or off
        // per sample: cisset (isset($C[$z])), ctruthy (if ($c)), cfalse ($C[$z] === false)
        int cool_feed = feeds[COOLING].on, cool_auto = 0;
        if (!cool_feed && auto_cool && on_heat) {
            double heat_kwh = 0, cool_kwh = 0;
            for (int64_t z = 0; z < n; z++) {
                double h = H[z];
                if (h == h && h >= 0) heat_kwh += h * interval / 3600;
                else cool_kwh += -1 * (h == h ? h : 0) * interval / 3600;
            }
            if (!(heat_kwh > cool_kwh * 4)) {
                cool_auto = 1;
                int cs = 0; int64_t cstart = 0, ctime = 0;
                for (int64_t z = 0; z < n; z++) {
                    double h = H[z];
                    if (h == h && h < 0) {
                        if (ctime == 0) cstart = z;
                        cs = 1; ctime += interval;
                    } else {
                        if (cs && ctime <= 300) for (int64_t y = cstart; y < z; y++) coolflag[y] = 2;
                        ctime = 0; cs = 0;
                    }
                    coolflag[z] = cs;
                }
            }
        }
        int cooling_enable = cool_feed || cool_auto;
        #define CISSET(z) (cool_feed ? data[COOLING][z] == data[COOLING][z] : 1)
        #define CTRUTHY(z) (cool_feed ? (data[COOLING][z] == data[COOLING][z] && data[COOLING][z] != 0) : coolflag[z] == 1)
        #define CSTRICTFALSE(z) (cool_feed ? 0 : coolflag[z] == 0)
        #define DTRUTHY(z) (D[z] == D[z] && D[z] != 0)

        // ---- process_aux, process_boiler
        double imm = 0, boil = 0;
        if (feeds[IMMERSION].on) for (int64_t z = 0; z < n; z++) { double v = data[IMMERSION][z]; if (v == v && v >= 0 && v < 20000) imm += v * ptk; }
        if (feeds[BOILER].on) for (int64_t z = 0; z < n; z++) { double v = data[BOILER][z]; if (v == v && v >= 0 && v < 500000) boil += v * ptk; }

        // ---- calculate_window_cops: combined, running, cooling, water, space
        double wek[5] = {0}, whk[5] = {0}; int64_t wdl[5] = {0};
        if (on_heat) {
            for (int64_t z = 0; z < n; z++) {
                double e = E[z], h = H[z];
                if (e == e && h == h && e >= 0) {
                    int cool = cooling_enable && CISSET(z) && CTRUTHY(z);
                    if (cool) h = -1 * h;
                    double ee = e * ptk, hh = h * ptk;
                    wek[0] += ee; whk[0] += hh; wdl[0] += interval;
                    if (e >= sp) {
                        wek[1] += ee; whk[1] += hh; wdl[1] += interval;
                        int cat = 0;
                        if (cool) cat = 2;
                        else if (on_d) cat = DTRUTHY(z) ? 3 : 4;
                        if (cat) { wek[cat] += ee; whk[cat] += hh; wdl[cat] += interval; }
                    }
                }
            }
        }

        // ---- process_stats: elec, heat, flowT, returnT, outsideT, roomT x combined, running, cooling, water, space
        static const int PSKEYS[6] = { ELEC, HEAT, FLOWT, RETURNT, OUTSIDET, ROOMT };
        double psum[6][5]; int64_t pcnt[6][5];
        memset(psum, 0, sizeof psum); memset(pcnt, 0, sizeof pcnt);
        for (int z = 0; z < n; z++) {
            double p = E[z];
            int c = cooling_enable && CISSET(z) && CTRUTHY(z);
            int cat = 0;
            if (p == p && p >= sp) {
                if (c) cat = 2; else if (on_d) cat = DTRUTHY(z) ? 3 : 4; else cat = 1;
            }
            for (int i = 0; i < 6; i++) {
                int k = PSKEYS[i];
                if (!feeds[k].on) continue;
                double v = data[k][z];
                if (v != v) continue;
                if (k == HEAT && cooling_enable && c) v = -1 * v;
                psum[i][0] += v; pcnt[i][0]++;
                if (cat) {
                    psum[i][1] += v; pcnt[i][1]++;
                    if (cat > 1) { psum[i][cat] += v; pcnt[i][cat]++; }
                }
            }
        }

        // ---- carnot_simulator: combined, running, space, water
        int carnot_on = on_heat && on_f && on_r && on_o;
        double csum[4] = {0}; int64_t cn[4] = {0};
        if (carnot_on) {
            double ambient = NAN;
            for (int64_t z = 0; z < n; z++) {
                double fz = F[z], rz = R[z];
                if (O[z] == O[z]) ambient = O[z];
                if (E[z] != E[z] || H[z] != H[z] || fz != fz || rz != rz || ambient != ambient) continue;
                int cool_strict_false = !(cooling_enable && CISSET(z)) || CSTRICTFALSE(z);
                int dhw = on_d && DTRUTHY(z);
                double a = fz + 2 + 273;
                double b = a - (ambient + -6 + 273);
                double carnot = b != 0 ? a / b : 0;
                double e = E[z];
                if (e < sp) e = 0;
                double ideal = e * carnot;
                double dt = fz - rz;
                if (dt < -0.2 && cool_strict_false) ideal *= -1;
                csum[0] += ideal; cn[0]++;
                if (e >= sp) {
                    csum[1] += ideal; cn[1]++;
                    if (on_d) { if (dhw) { csum[3] += ideal; cn[3]++; } else { csum[2] += ideal; cn[2]++; } }
                }
            }
        }

        // ---- process_defrosts
        double defrost = 0;
        if (on_heat) for (int64_t z = 0; z < n; z++) if (H[z] == H[z] && H[z] < 0) defrost += -1 * H[z] * ptk;

        // ---- process_weighted_average
        double wfs = 0, wes = 0, whs = 0, wfmo = 0, wos = 0, wdts = 0, kh = 0, ke = 0, kce = 0, ker = 0, khr = 0;
        int64_t ton = 0, ttot = 0, cycles = 0; int cyc = 0;
        if (carnot_on) {
            for (int64_t z = 0; z < n; z++) {
                double e = E[z], h = H[z], fz = F[z], rz = R[z], oz = O[z];
                if (e != e || h != h || fz != fz || rz != rz || oz != oz) continue;
                int cool = cooling_enable && CISSET(z) && CTRUTHY(z);
                if (cool) h = -1 * h;
                if (h < 0) continue;
                double dt = fz - rz;
                double ideal = 0;
                double cond = fz + 2 + 273.15;
                double evap = oz - 6 + 273.15;
                double cdt = cond - evap;
                if (cdt > 0) ideal = cond / cdt;
                wfs += h * fz * ptk;
                wes += e * e * ptk;
                whs += h * h * ptk;
                wdts += h * dt * ptk;
                wos += h * oz * ptk;
                wfmo += h * (fz - oz) * ptk;
                if (dt > 1 && h > 0 && ideal > 0) {
                    if (cyc == 0) cycles++;
                    cyc = 1;
                    kce += (h / ideal) * ptk;
                    ker += e * ptk;
                    khr += h * ptk;
                    ton += interval;
                } else {
                    cyc = 0;
                }
                kh += h * ptk;
                ke += e * ptk;
                ttot += interval;
            }
        }

        // ---- compressor_starts
        int64_t starts = 0, telapsed = 0; int state = -1, last = -1;
        for (int64_t z = 0; z < n; z++) {
            if (E[z] != E[z]) continue;
            last = state;
            state = E[z] >= sp ? 1 : 0;
            if (last == 0 && state == 1) starts++;
            telapsed += interval;
        }

        // ---- quality: null count after remove_null_values
        static const int QKEYS[6] = { ELEC, HEAT, FLOWT, RETURNT, OUTSIDET, ROOMT };

        // ---- output
        printf("{\"start\":%lld,\"end\":%lld,\"interval\":%lld,\"n\":%lld,", start, end, (long long) interval, (long long) n);
        printf("\"err\":");
        if (err_early) printf("[0,0]");
        else if (err_null) printf("[null,null]");
        else { printf("[%lld,", (long long) err_time); print_num(err_kwh); printf("]"); }
        printf(",\"imm\":"); print_num(imm);
        printf(",\"boil\":"); print_num(boil);
        printf(",\"wc\":");
        if (!on_heat) printf("null");
        else {
            printf("{\"ek\":["); for (int i = 0; i < 5; i++) { if (i) printf(","); print_num(wek[i]); }
            printf("],\"hk\":["); for (int i = 0; i < 5; i++) { if (i) printf(","); print_num(whk[i]); }
            printf("],\"dl\":["); for (int i = 0; i < 5; i++) printf(i ? ",%lld" : "%lld", (long long) wdl[i]);
            printf("]}");
        }
        printf(",\"ps\":{");
        int first = 1;
        for (int i = 0; i < 6; i++) {
            if (!feeds[PSKEYS[i]].on) continue;
            printf(first ? "\"%d\":[" : ",\"%d\":[", i); first = 0;
            for (int c = 0; c < 5; c++) { if (c) printf(","); printf("["); print_num(psum[i][c]); printf(",%lld]", (long long) pcnt[i][c]); }
            printf("]");
        }
        printf("},\"carnot\":");
        if (!carnot_on) printf("null");
        else { printf("["); for (int i = 0; i < 4; i++) { if (i) printf(","); printf("["); print_num(csum[i]); printf(",%lld]", (long long) cn[i]); } printf("]"); }
        printf(",\"defrost\":"); print_num(defrost);
        printf(",\"wa\":");
        if (!carnot_on) printf("null");
        else {
            double wv[11] = { wfs, wes, whs, wfmo, wos, wdts, kh, ke, kce, ker, khr };
            printf("["); for (int i = 0; i < 11; i++) { if (i) printf(","); print_num(wv[i]); }
            printf(",%lld,%lld,%lld]", (long long) ton, (long long) ttot, (long long) cycles);
        }
        printf(",\"starts\":[%lld,%lld]", (long long) starts, (long long) telapsed);
        printf(",\"q\":[");
        for (int i = 0; i < 6; i++) {
            if (i) printf(",");
            if (!feeds[QKEYS[i]].on) { printf("null"); continue; }
            int64_t nulls = 0; for (int64_t z = 0; z < n; z++) if (data[QKEYS[i]][z] != data[QKEYS[i]][z]) nulls++;
            printf("[%lld,%lld]", (long long) n, (long long) nulls);
        }
        printf("]}\n");
    }
    if (fflush(stdout) != 0) die("write failed");
    return 0;
}
