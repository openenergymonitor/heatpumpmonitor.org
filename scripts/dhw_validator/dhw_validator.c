// Compare two hot-water flags for one heat pump, day by day: the system's own heatpump_dhw feed
// (measured) and the dhw_predicted feed from analysis/dhw_detection (a prediction, not a measurement).
// Driven by dhw_validator.php, which finds the feeds and prints the comparison.
//
// Each flag splits the heat pump's electricity and heat between hot water and space heating with the
// myheatpump app's own rule (calculate_window_cops, as scripts/daily_processor/mhp_daily.c): 10 s
// samples read as MyHeatPumpFeedReader::get_day reads them, gaps under 900 s filled
// (remove_null_values), and a sample counted when elec and heat are both present, elec >= 0 and
// elec >= the starting power; it is hot water when the flag is present and not 0, else space heating.
// Samples flagged as cooling by a heatpump_cooling feed are left out, as the app leaves them out of
// water and space; the app's auto-detected cooling is not done here.
//
// stdin:
//   <phpfina dir, with trailing />
//   <starting power W>
//   <number of feeds>, then per feed: <key> <feed id> <interval> <start time>
//       keys: elec heat dhw pred (all required), cooling (optional)
//   <number of days>, then per day: <start> <end>   (24 h or less each)
// stdout: one line of JSON per day, in order:
//   {"day":start, "run":[s,e,h], "m":[s,e,h], "p":[s,e,h], "both":[s,e,h], "m_only":[s,e,h],
//    "p_only":[s,e,h], "neither":[s,e,h], "m_missing":[s,e,h], "p_missing":[s,e,h],
//    "m_starts":n, "p_starts":n}
//   [s,e,h]: running seconds, elec kWh, heat kWh. run: every running sample; m and p: hot water by
//   the measured and predicted flag; both..neither: the four ways the two can agree or not (sum to run);
//   *_missing: running samples with no value for that flag (counted as space heating, as the app does).
//   *_starts: the flag going from off (or missing) to on, at any sample, running or not.
// Exit 1 with a message on stderr on bad input or a feed that can't be opened.
//
// Build: make (gcc -O2 -Wall -o dhw_validator dhw_validator.c -lm)

#include <stdio.h>
#include <stdlib.h>
#include <stdint.h>
#include <string.h>
#include <math.h>
#include <fcntl.h>
#include <unistd.h>
#include <sys/stat.h>

#define INTERVAL 10
#define FILL_MAX_S 900

enum { ELEC, HEAT, DHW, PRED, COOLING, NKEYS };
static const char *KEYS[NKEYS] = { "elec", "heat", "dhw", "pred", "cooling" };

typedef struct { int on; int fd; int64_t interval, start_time; } Feed;
static Feed feeds[NKEYS];
static double *data[NKEYS];
static float *native;
static int64_t native_cap;

static void die(const char *m) { fprintf(stderr, "dhw_validator: %s\n", m); exit(1); }

static float *read_native(int fd, int64_t p0, int64_t n, int64_t *got)
{
    if (n > native_cap) {
        native = realloc(native, sizeof(float) * n);
        if (!native) die("out of memory");
        native_cap = n;
    }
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

// MyHeatPumpFeedReader::get_day for a PHPFina feed, as mhp_daily.c
static void get_day(Feed *f, int64_t start, int64_t interval, int64_t count, double *out)
{
    for (int64_t k = 0; k < count; k++) out[k] = NAN;
    struct stat st;
    if (fstat(f->fd, &st) != 0) return;
    int64_t npoints = st.st_size / 4;
    if (npoints == 0) return;
    int64_t fi = f->interval, fs = f->start_time, fe = fs + fi * (npoints - 1);

    if (interval <= fi) {
        // the value at the start of each slot within the feed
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
        // the mean of the values present in each slot
        int64_t first = clamp_pos(floor((double) (start - fs) / fi), npoints);
        int64_t final = clamp_pos(floor((double) (start + count * interval - fs) / fi), npoints);
        if (final <= first) return;
        int64_t got;
        float *nat = read_native(f->fd, first, final - first, &got);
        for (int64_t k = 0; k < count; k++) {
            int64_t t = start + k * interval;
            int64_t ps = clamp_pos(floor((double) (t - fs) / fi), npoints);
            int64_t pe = clamp_pos(floor((double) (t + interval - fs) / fi), npoints);
            double sum = 0;
            int64_t n = 0;
            for (int64_t p = ps; p < pe; p++) {
                if (p - first >= got) break;
                double v = nat[p - first];
                if (v == v) { sum += v; n++; }
            }
            if (n > 0) out[k] = sum / n;
        }
    }
}

// remove_null_values, as mhp_daily.c: a run of gaps is filled with the value before it when the next
// value comes less than 900 s after that one; runs at either end of the day are kept
static void remove_null_values(double *d, int64_t n, int64_t interval)
{
    int64_t i = 0;
    while (i < n) {
        if (d[i] == d[i]) { i++; continue; }
        int64_t a = i;
        while (i < n && d[i] != d[i]) i++;
        int64_t b = i - 1;
        if (a > 0 && b + 1 < n && (b + 1 - (a - 1)) * interval < FILL_MAX_S) {
            for (int64_t x = a; x <= b; x++) d[x] = d[a - 1];
        }
    }
}

typedef struct { int64_t s; double e, h; } Acc;

static void add(Acc *a, double e, double h)
{
    a->s += INTERVAL;
    a->e += e;
    a->h += h;
}

static void print_acc(const char *name, const Acc *a)
{
    printf(",\"%s\":[%lld,%.17g,%.17g]", name, (long long) a->s, a->e, a->h);
}

int main(void)
{
    char dir[1024];
    if (scanf("%1023s", dir) != 1) die("no phpfina dir");
    double sp;
    if (scanf("%lf", &sp) != 1) die("bad starting power");
    int nf;
    if (scanf("%d", &nf) != 1 || nf < 0) die("bad feed count");
    for (int i = 0; i < nf; i++) {
        char key[64];
        long long id, iv, st;
        if (scanf("%63s %lld %lld %lld", key, &id, &iv, &st) != 4) die("bad feed line");
        int k = -1;
        for (int j = 0; j < NKEYS; j++) if (!strcmp(key, KEYS[j])) k = j;
        if (k < 0) die("unknown feed key");
        if (iv <= 0) die("bad feed interval");
        char path[1200];
        snprintf(path, sizeof path, "%s%lld.dat", dir, id);
        feeds[k].fd = open(path, O_RDONLY);
        if (feeds[k].fd < 0) die("cannot open feed");
        feeds[k].on = 1;
        feeds[k].interval = iv;
        feeds[k].start_time = st;
    }
    for (int k = ELEC; k <= PRED; k++) if (!feeds[k].on) die("elec, heat, dhw and pred feeds are all required");

    int ndays;
    if (scanf("%d", &ndays) != 1 || ndays < 0) die("bad day count");
    long long *days = malloc(sizeof(long long) * 2 * (ndays > 0 ? ndays : 1));
    if (!days) die("out of memory");
    for (int d = 0; d < ndays; d++) {
        if (scanf("%lld %lld", &days[2 * d], &days[2 * d + 1]) != 2) die("bad day line");
        if (days[2 * d + 1] <= days[2 * d] || days[2 * d + 1] - days[2 * d] > 90000) die("bad day length");
    }

    int64_t cap = 0;
    int m_prev = 0, p_prev = 0;   // each flag's state at the end of the day before, for starts
    const double ptk = (double) INTERVAL / 3600000.0;

    for (int day = 0; day < ndays; day++) {
        int64_t start = days[2 * day], end = days[2 * day + 1];
        int64_t n = ((end - INTERVAL) - start) / INTERVAL + 1;
        if (n > cap) {
            for (int k = 0; k < NKEYS; k++) {
                data[k] = realloc(data[k], sizeof(double) * n);
                if (!data[k]) die("out of memory");
            }
            cap = n;
        }
        for (int k = 0; k < NKEYS; k++) {
            if (!feeds[k].on) continue;
            get_day(&feeds[k], start, INTERVAL, n, data[k]);
            remove_null_values(data[k], n, INTERVAL);
        }
        double *E = data[ELEC], *H = data[HEAT], *D = data[DHW], *P = data[PRED], *C = data[COOLING];

        Acc run = {0}, m = {0}, p = {0}, both = {0}, m_only = {0}, p_only = {0}, neither = {0};
        Acc m_missing = {0}, p_missing = {0};
        long m_starts = 0, p_starts = 0;

        for (int64_t z = 0; z < n; z++) {
            int mz = D[z] == D[z] && D[z] != 0;
            int pz = P[z] == P[z] && P[z] != 0;
            if (mz && !m_prev) m_starts++;
            if (pz && !p_prev) p_starts++;
            m_prev = mz;
            p_prev = pz;

            double e = E[z], h = H[z];
            if (!(e == e && h == h && e >= 0 && e >= sp)) continue;
            if (feeds[COOLING].on && C[z] == C[z] && C[z] != 0) continue;
            double ee = e * ptk, hh = h * ptk;
            add(&run, ee, hh);
            if (mz) add(&m, ee, hh);
            if (pz) add(&p, ee, hh);
            add(mz ? (pz ? &both : &m_only) : (pz ? &p_only : &neither), ee, hh);
            if (D[z] != D[z]) add(&m_missing, ee, hh);
            if (P[z] != P[z]) add(&p_missing, ee, hh);
        }

        printf("{\"day\":%lld", (long long) start);
        print_acc("run", &run);
        print_acc("m", &m);
        print_acc("p", &p);
        print_acc("both", &both);
        print_acc("m_only", &m_only);
        print_acc("p_only", &p_only);
        print_acc("neither", &neither);
        print_acc("m_missing", &m_missing);
        print_acc("p_missing", &p_missing);
        printf(",\"m_starts\":%ld,\"p_starts\":%ld}\n", m_starts, p_starts);
    }
    return 0;
}
