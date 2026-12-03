// The day by day feed scan of system_measurements.php (scan_days_php,
// roll_windows, scan_events, loop_event, half_way) in C. Driven by scan_c.php,
// which rounds the raw sums printed here and builds each day as the PHP does;
// scan_compare.php checks the two give the same days. Any change to the scan
// in system_measurements.php has to be made here too.
//
// Input (stdin):
//   <phpfina dir>
//   <starting power W>
//   <number of feeds>
//   <key> <feed id> <interval> <start time> <npoints>     per feed; keys as the PHP:
//       elec heat flowT returnT flowrate outsideT roomT dhw cooling (heat and elec required)
//   <number of days>
//   <day start> <next day start>                          per day, local midnights
// Output (stdout): one line of JSON per day, in order, with the day's raw sums:
//   day, heat_n, heat_sum, out_n, out_sum, room_n, room_sum, hourly, room_hourly (hour means, null under
//   half the hour), sp_h, sp_hf, sp_ho, sp_hoh, hmax, hmax_start, fmax, fmax_start,
//   fm [[outside bin, flow bin, Wh]...] in the order first met, ev (events, unrounded) or absent
// Exit status 1 with a message on stderr on bad input or a feed that can't be read.
//
// Build: make (gcc -O2 -o measurements_scan measurements_scan.c -lm)

#define _GNU_SOURCE
#include <stdio.h>
#include <stdlib.h>
#include <string.h>
#include <stdint.h>
#include <math.h>
#include <fcntl.h>
#include <unistd.h>

// As system_measurements.php
#define FILL_MAX_S 900
#define BIN_S 600
#define WINDOW_BINS 24
#define WINDOW_HEAT_COVERAGE 0.9
#define WINDOW_SPACE_MIN_S 7200
#define ROOM_T 20
#define FLOWMAP_OUTSIDE_BINS 4
#define FLOWMAP_FLOW_BINS 4
#define FLOWMAP_MIN_OUTSIDE (-25)
#define FLOWMAP_MAX_OUTSIDE 15
#define FLOWMAP_MIN_FLOW 15
#define FLOWMAP_MAX_FLOW 80
#define CP_L 4130
#define LOOP_STEP_K 8
#define LOOP_MIN_DELAY_S 3
#define LOOP_MAX_DELAY_S 300
#define FLOW_CAL_MIN 360
#define START_SKIP 6
#define START_MAX 180
#define START_MIN 30
#define START_MIN_RISE 2
#define EMIT_N 1.3
#define EMIT_STEADY 0.0005
#define EVENT_LOOKBACK 12
#define EVENT_LOOKAHEAD (START_SKIP + START_MAX + 4)
#define PUMP_SETTLE_S 180
#define PUMP_FLOW_SHARE 0.3
#define PUMP_MIN_LPM 3
#define METER_STEADY_S 600

#define TAIL (EVENT_LOOKBACK + EVENT_LOOKAHEAD)
#define MAX_N 9360                   // samples in a day: 26 hours, more than any DST day

enum { ELEC, HEAT, FLOWT, RETURNT, FLOWRATE, OUTSIDET, ROOMT, DHW, COOLING, NKEYS };
static const char *KEYS[NKEYS] = { "elec", "heat", "flowT", "returnT", "flowrate", "outsideT", "roomT", "dhw", "cooling" };

typedef struct {
    int present;
    int fd;
    long interval, start, npoints;
    long gap;          // fill state, as fill_nulls
    double value;
} Feed;

static Feed feeds[NKEYS];

static void die(const char *msg) { fprintf(stderr, "%s\n", msg); exit(1); }

// ---------------------------------------------------------------------------
// Output

typedef struct { char *s; size_t n, cap; } Buf;

static void bput(Buf *b, const char *s, size_t len)
{
    if (b->n + len + 1 > b->cap) {
        b->cap = (b->n + len + 1) * 2;
        b->s = realloc(b->s, b->cap);
        if (!b->s) die("out of memory");
    }
    memcpy(b->s + b->n, s, len);
    b->n += len;
    b->s[b->n] = 0;
}
static void bstr(Buf *b, const char *s) { bput(b, s, strlen(s)); }
static void bint(Buf *b, long v) { char t[32]; int l = snprintf(t, sizeof t, "%ld", v); bput(b, t, l); }
// A float as PHP holds it: exact (%.17g), and always read back as a float
static void bnum(Buf *b, double v)
{
    if (!isfinite(v)) { bstr(b, "null"); return; }
    char t[40];
    int l = snprintf(t, sizeof t, "%.17g", v);
    if (!strpbrk(t, ".eE")) { t[l++] = '.'; t[l++] = '0'; t[l] = 0; }
    bput(b, t, l);
}

// ---------------------------------------------------------------------------
// Feeds, as load_block and fill_nulls

static float rawbuf[MAX_N + 2];

static void load_block(Feed *f, long t0, long n, double *out)
{
    long p0 = (t0 - f->start) / f->interval;    // truncates toward zero, as intdiv
    long p1 = ((t0 + (n - 1) * 10) - f->start) / f->interval;
    if (p0 < 0) p0 = 0;
    if (p1 >= f->npoints) p1 = f->npoints - 1;
    long got = 0;
    if (p1 >= p0) {
        long want = p1 - p0 + 1;
        float *raw = rawbuf;
        float *heap = NULL;
        if (want > MAX_N + 2) { heap = malloc(want * sizeof(float)); if (!heap) die("out of memory"); raw = heap; }
        ssize_t r = pread(f->fd, raw, want * sizeof(float), p0 * (off_t) sizeof(float));
        got = r > 0 ? r / (long) sizeof(float) : 0;
        for (long j = 0; j < n; j++) {
            long t = t0 + j * 10;
            if (t < f->start) { out[j] = NAN; continue; }
            long idx = (t - f->start) / f->interval - p0;
            out[j] = (idx >= 0 && idx < got) ? (double) raw[idx] : NAN;
        }
        free(heap);
    } else {
        for (long j = 0; j < n; j++) out[j] = NAN;
    }
}

static void fill_nulls(double *d, long n, Feed *f)
{
    for (long j = 0; j < n; j++) {
        if (d[j] == d[j]) {
            if (f->gap > 0 && (f->gap + 1) * 10 < FILL_MAX_S && f->value == f->value) {
                long fs = j - f->gap;
                if (fs < 0) fs = 0;
                for (long k = fs; k < j; k++) d[k] = f->value;
            }
            f->value = d[j];
            f->gap = 0;
        } else {
            f->gap++;
        }
    }
}

// ---------------------------------------------------------------------------
// Events, as scan_events, loop_event and half_way

static int dhw_at(const double *D, long i) { return D != NULL && D[i] >= 0.5; }

// First fractional index from i0 (before i_max) where a falls to level; 0 if none
static int half_way(const double *a, long i0, double level, long i_max, double *res)
{
    for (long i = i0 > 1 ? i0 : 1; i < i_max; i++) {
        if (!(a[i] <= level)) continue;
        if (a[i - 1] <= level) { *res = (double) (i - 1 >= i0 ? i - 1 : i); return 1; }
        *res = (double) (i - 1) + (a[i - 1] - level) / (a[i - 1] - a[i]);
        return 1;
    }
    return 0;
}

static double array_sum6(const double *a) { double s = 0; for (int i = 0; i < 6; i++) s += a[i]; return s; }

// [delay s, flow rate l/min, volume L, return step K] in ev; 0 if no event
static int loop_event(const double *F, const double *R, const double *H, const double *FR, int has_frk, double fr_k,
    long j, double *ev)
{
    const double *rb = R + j - 7, *fb = F + j - 7;
    double rs = array_sum6(rb), fs = array_sum6(fb);
    if (isnan(rs) || isnan(fs)) return 0;
    double rmax = rb[0], rmin = rb[0], fmax = fb[0], fmin = fb[0];
    for (int i = 1; i < 6; i++) {
        if (rb[i] > rmax) rmax = rb[i];
        if (rb[i] < rmin) rmin = rb[i];
        if (fb[i] > fmax) fmax = fb[i];
        if (fb[i] < fmin) fmin = fb[i];
    }
    if (rmax - rmin > 1 || fmax - fmin > 1) return 0;
    double Rb = rs / 6, Fb = fs / 6;
    double Ra = INFINITY; for (long i = j; i <= j + 30; i++) if (R[i] < Ra) Ra = R[i];
    double Fa = INFINITY; for (long i = j; i <= j + 60; i++) if (F[i] < Fa) Fa = F[i];
    double dR = Rb - Ra, dF = Fb - Fa;
    if (dR < LOOP_STEP_K || dF < 0.5 * dR) return 0;

    double tR, tF;
    if (!half_way(R, j - 1, (Rb + Ra) / 2, j + 31, &tR)) return 0;
    if (!half_way(F, (long) floor(tR), (Fb + Fa) / 2, j + 61, &tF)) return 0;
    double delay = (tF - tR) * 10;
    if (delay < LOOP_MIN_DELAY_S || delay > LOOP_MAX_DELAY_S) return 0;

    long a = (long) floor(tR), z = (long) ceil(tF);
    double sh = 0, sdt = 0, sfr = 0;
    long nfr = 0;
    for (long i = a; i <= z; i++) {
        double dt = F[i] - R[i];
        if (!(H[i] > 0) || !(dt >= 3)) return 0;
        sh += H[i]; sdt += dt;
        if (FR != NULL && FR[i] == FR[i]) { sfr += FR[i]; nfr++; }
    }
    double q = (has_frk && nfr == z - a + 1) ? fr_k * sfr / nfr : sh / (CP_L * sdt) * 60;
    ev[0] = delay; ev[1] = q; ev[2] = delay * q / 60; ev[3] = dR;
    return 1;
}

static double M[TAIL + MAX_N], X[TAIL + MAX_N];

// Appends ,"ev":{...} for the buffer (n samples, t0 the time of the first)
static void scan_events(Buf *o, double **b, long n, long t0, long d0, long d1, long e0, long e1, double sp)
{
    const double *F = b[FLOWT], *R = b[RETURNT], *H = b[HEAT], *E = b[ELEC];
    const double *D = b[DHW], *FR = b[FLOWRATE], *RM = b[ROOMT];

    double rs = 0; long rn = 0;
    if (RM != NULL) for (long i = d0; i < d1; i++) if (RM[i] == RM[i]) { rs += RM[i]; rn++; }
    int room_feed = rn >= 0.5 * (d1 - d0);
    double rmean = room_feed ? rs / rn : ROOM_T;
    for (long i = 0; i < n; i++) {
        M[i] = (F[i] + R[i]) / 2;
        X[i] = M[i] - (room_feed && RM[i] == RM[i] ? RM[i] : rmean);
    }

    int has_frk = 0; double fr_k = 0;
    int has_meter = 0; double mh = 0, mf = 0; long mc = 0;
    if (FR != NULL) {
        double sh = 0, sf = 0; long c = 0;
        for (long i = d0; i < d1; i++) {
            double dt = F[i] - R[i];
            if (E[i] >= sp && dt >= 3 && H[i] > 200 && FR[i] > 0) { sh += H[i]; sf += FR[i] * dt; c++; }
        }
        if (c >= FLOW_CAL_MIN && sf > 0) { fr_k = sh / ((double) CP_L / 60 * sf); has_frk = 1; }

        long on = 0;
        for (long i = 0; i < d1; i++) {
            if (!(E[i] >= sp)) { on = 0; continue; }
            on++;
            if (i < d0 || on * 10 < METER_STEADY_S || dhw_at(D, i) || !(H[i] > 0) || !(FR[i] > 0)) continue;
            double dt = F[i] - R[i];
            if (!(dt == dt)) continue;
            mh += H[i]; mf += FR[i] * dt; mc++;
        }
        has_meter = 1;
    }

    int has_pump = 0; long pn = 0; double se = 0;
    if (FR != NULL && has_frk) {
        double fs = 0; long fn = 0;
        for (long i = d0; i < d1; i++) if (E[i] >= sp && FR[i] > 0) { fs += FR[i]; fn++; }
        double a = PUMP_MIN_LPM / fr_k, bb = PUMP_FLOW_SHARE * (fn >= 30 ? fs / fn : 0);
        double fmin = bb > a ? bb : a;      // PHP max: the first unless the second is greater
        long off = 0, pon = 0;
        for (long i = 0; i < d1; i++) {
            pon = FR[i] >= fmin ? pon + 1 : 0;
            if (E[i] >= sp) { off = 0; continue; }
            off = off + 1 < pon ? off + 1 : pon;
            if (i < d0 || off * 10 < PUMP_SETTLE_S || !(E[i] == E[i]) || dhw_at(D, i)) continue;
            pn++; se += E[i];
        }
        if (pn > 0) has_pump = 1;
    }

    double shx = 0, sxx = 0; long ne = 0;
    long i_end = d1 < n - 3 ? d1 : n - 3;
    for (long i = d0 > 3 ? d0 : 3; i < i_end; i++) {
        if (!(E[i] >= sp) || dhw_at(D, i) || !(H[i] > 0) || !(X[i] > 2)) continue;
        double dm = (M[i + 3] - M[i - 3]) / 60;
        if (!(fabs(dm) < EMIT_STEADY)) continue;
        double p = pow(X[i], EMIT_N);
        shx += H[i] * p; sxx += p * p; ne++;
    }

    bstr(o, ",\"ev\":{\"loop\":[");
    int first = 1;
    long j_end = e1 < n - 70 ? e1 : n - 70;
    for (long j = e0 > EVENT_LOOKBACK ? e0 : EVENT_LOOKBACK; j < j_end; j++) {
        if (!(R[j - 1] - R[j + 5] >= LOOP_STEP_K) || R[j - 2] - R[j + 4] >= LOOP_STEP_K) continue;
        double ev[4];
        if (loop_event(F, R, H, FR, has_frk, fr_k, j, ev)) {
            if (!first) bstr(o, ",");
            first = 0;
            bstr(o, "["); bint(o, t0 + j * 10);
            for (int k = 0; k < 4; k++) { bstr(o, ","); bnum(o, ev[k]); }
            bstr(o, "]");
        }
        j += 59;
    }

    bstr(o, "],\"starts\":[");
    first = 1;
    long s_end = e1 < n - START_SKIP - START_MAX ? e1 : n - START_SKIP - START_MAX;
    for (long i = e0 > 1 ? e0 : 1; i < s_end; i++) {
        if (!(E[i] >= sp) || !(E[i - 1] < sp) || dhw_at(D, i)) continue;
        long j = i + START_SKIP;
        double q = 0, sx = 0;
        long k = j;
        if (M[j] == M[j]) {
            while (k - j < START_MAX && E[k] >= sp && !dhw_at(D, k) && H[k] > 0 && X[k] == X[k]) {
                q += H[k] * 10; sx += pow(X[k] > 0 ? X[k] : 0, EMIT_N) * 10; k++;
            }
            double rise = k > j ? M[k - 1] - M[j] : 0;
            if (k - j >= START_MIN && rise > START_MIN_RISE) {
                if (!first) bstr(o, ",");
                first = 0;
                bstr(o, "["); bint(o, t0 + i * 10);
                bstr(o, ","); bnum(o, q); bstr(o, ","); bnum(o, sx); bstr(o, ","); bnum(o, rise);
                bstr(o, ","); bint(o, (k - j) * 10); bstr(o, "]");
            }
        }
        if (k > i) i = k;
    }

    bstr(o, "],\"emit\":["); bnum(o, shx); bstr(o, ","); bnum(o, sxx); bstr(o, ","); bint(o, ne);
    bstr(o, "],\"room\":"); bint(o, room_feed);
    bstr(o, ",\"meter\":");
    if (has_meter) { bstr(o, "["); bnum(o, mh); bstr(o, ","); bnum(o, mf); bstr(o, ","); bint(o, mc); bstr(o, "]"); }
    else bstr(o, "null");
    bstr(o, ",\"pump\":");
    if (has_pump) { bstr(o, "["); bint(o, pn); bstr(o, ","); bnum(o, se); bstr(o, "]"); }
    else bstr(o, "null");
    bstr(o, ",\"fr_k\":");
    if (has_frk) bnum(o, fr_k); else bstr(o, "null");
    bstr(o, "}");
}

// ---------------------------------------------------------------------------
// Days

typedef struct { long t; double hs; long hn; double hf, h; long sn; long day; } Bin;

// A day waiting for the 4 hour windows that start in it and end the next day
typedef struct {
    long day;
    int has_hmax, has_fmax;
    double hmax, fmax;
    long hmax_start, fmax_start;
    Buf body;
} Pending;

static void print_day(Pending *p)
{
    printf("{\"day\":%ld,\"hmax\":", p->day);
    Buf b = {0};
    if (p->has_hmax) bnum(&b, p->hmax); else bstr(&b, "null");
    bstr(&b, ",\"hmax_start\":");
    if (p->has_hmax) bint(&b, p->hmax_start); else bstr(&b, "null");
    bstr(&b, ",\"fmax\":");
    if (p->has_fmax) bnum(&b, p->fmax); else bstr(&b, "null");
    bstr(&b, ",\"fmax_start\":");
    if (p->has_fmax) bint(&b, p->fmax_start); else bstr(&b, "null");
    fputs(b.s, stdout);
    fputs(p->body.s, stdout);
    fputs("}\n", stdout);
    free(b.s);
    p->body.n = 0;
    if (p->body.s) p->body.s[0] = 0;
}

static Bin *bins;
static long nbins;

// As roll_windows: each full 4 hour window, credited to the day it starts in
static void roll_windows(Pending *days, int ndays_pending)
{
    double cover = WINDOW_HEAT_COVERAGE * WINDOW_BINS * BIN_S / 10;
    for (long i = 0; i + WINDOW_BINS <= nbins; i++) {
        long start = bins[i].t;
        Pending *p = NULL;
        for (int k = 0; k < ndays_pending; k++) if (days[k].day == bins[i].day) p = &days[k];
        if (!p) continue;

        double heat_sum = 0, hf = 0, h = 0;
        long heat_n = 0, sn = 0;
        for (long k = i; k < i + WINDOW_BINS; k++) {
            heat_sum += bins[k].hs; heat_n += bins[k].hn;
            hf += bins[k].hf; h += bins[k].h; sn += bins[k].sn;
        }
        if (heat_n >= cover) {
            double kw = heat_sum / heat_n / 1000;
            if (!p->has_hmax || kw > p->hmax) { p->hmax = kw; p->hmax_start = start; p->has_hmax = 1; }
        }
        if (sn * 10 >= WINDOW_SPACE_MIN_S && h > 0) {
            double f = hf / h;
            if (!p->has_fmax || f > p->fmax) { p->fmax = f; p->fmax_start = start; p->has_fmax = 1; }
        }
    }
}

#define FM_NX ((FLOWMAP_MAX_OUTSIDE - FLOWMAP_MIN_OUTSIDE) * FLOWMAP_OUTSIDE_BINS)
#define FM_NY ((FLOWMAP_MAX_FLOW - FLOWMAP_MIN_FLOW) * FLOWMAP_FLOW_BINS)
static double fm_sum[FM_NX * FM_NY];
static int fm_order[FM_NX * FM_NY];

int main(void)
{
    char dir[4096];
    double sp;
    int nf;
    if (scanf("%4095s %lf %d", dir, &sp, &nf) != 3) die("bad input");
    for (int i = 0; i < nf; i++) {
        char key[32]; long id, interval, start, npoints;
        if (scanf("%31s %ld %ld %ld %ld", key, &id, &interval, &start, &npoints) != 5) die("bad feed line");
        int k = -1;
        for (int j = 0; j < NKEYS; j++) if (!strcmp(key, KEYS[j])) k = j;
        if (k < 0) die("unknown feed key");
        if (interval <= 0) die("bad feed interval");
        char path[4200];
        snprintf(path, sizeof path, "%s/%ld.dat", dir, id);
        int fd = open(path, O_RDONLY);
        if (fd < 0) { fprintf(stderr, "cannot open %s\n", path); return 1; }
        feeds[k] = (Feed) { 1, fd, interval, start, npoints, 0, NAN };
    }
    if (!feeds[HEAT].present || !feeds[ELEC].present) die("heat and elec feeds required");
    long nd;
    if (scanf("%ld", &nd) != 1 || nd < 0) die("bad day count");
    long *dstart = malloc((nd + 1) * sizeof(long)), *dnext = malloc((nd + 1) * sizeof(long));
    for (long i = 0; i < nd; i++) {
        if (scanf("%ld %ld", &dstart[i], &dnext[i]) != 2) die("bad day line");
        long n = (dnext[i] - dstart[i]) / 10;
        if (n <= 0 || n > MAX_N || n % (BIN_S / 10)) die("bad day length");
    }

    int has_events = feeds[FLOWT].present && feeds[RETURNT].present;

    // Each feed's samples: the previous day's tail, then the day
    static double buf[NKEYS][TAIL + MAX_N];
    long tail_n = 0;

    bins = malloc((WINDOW_BINS + MAX_N / (BIN_S / 10)) * sizeof(Bin));
    nbins = 0;
    Pending pend[2] = {{0}};      // [0] the previous day, [1] this day
    int have_prev = 0;

    for (long di = 0; di < nd; di++) {
        long day = dstart[di];
        long n = (dnext[di] - day) / 10;
        double *d[NKEYS];
        for (int k = 0; k < NKEYS; k++) {
            if (!feeds[k].present) { d[k] = NULL; continue; }
            d[k] = buf[k] + tail_n;
            load_block(&feeds[k], day, n, d[k]);
            fill_nulls(d[k], n, &feeds[k]);
        }

        double heat_sum = 0, out_sum = 0, room_sum = 0, sp_hf = 0, sp_h = 0, sp_ho = 0, sp_hoh = 0;
        long heat_n = 0, out_n = 0, room_n = 0, sp_h_n = 0;
        double hour_sum[27] = {0}, rhour_sum[27] = {0};
        long hour_n[27] = {0}, rhour_n[27] = {0};
        long nfm = 0;
        const double *H = d[HEAT], *E = d[ELEC], *D = d[DHW], *C = d[COOLING];
        const double *O = d[OUTSIDET], *RM = d[ROOMT], *F = d[FLOWT];
        long bin_n = BIN_S / 10;
        Bin *bin = NULL;

        for (long j = 0; j < n; j++) {
            if (j % bin_n == 0) {
                bin = &bins[nbins++];
                *bin = (Bin) { day + j * 10, 0, 0, 0, 0, 0, day };
            }
            double heat = H[j], elec = E[j];
            int dhw = D != NULL && D[j] >= 0.5;
            int cool = C != NULL && C[j] >= 0.5;

            if (heat == heat) {
                if (cool) heat = -fabs(heat);
                heat_sum += heat; heat_n++;
                bin->hs += heat; bin->hn++;
            }
            if (O != NULL) {
                double o = O[j];
                if (o == o) { out_sum += o; out_n++; long h = j * 10 / 3600; hour_sum[h] += o; hour_n[h]++; }
            }
            if (RM != NULL) {
                double rt = RM[j];
                if (rt == rt) { room_sum += rt; room_n++; long h = j * 10 / 3600; rhour_sum[h] += rt; rhour_n[h]++; }
            }
            if (F != NULL && elec == elec && elec >= sp && !dhw && !cool && heat == heat) {
                double f = F[j];
                if (f == f) {
                    bin->sn++;
                    if (heat > 0) {
                        sp_hf += heat * f; sp_h += heat; sp_h_n++;
                        bin->hf += heat * f; bin->h += heat;
                        if (O != NULL && O[j] == O[j]) { sp_ho += heat * O[j]; sp_hoh += heat; }
                    }
                }
            }
            if (F != NULL && O != NULL && heat > 0 && elec >= sp && !cool && !dhw) {
                double f = F[j], o = O[j];
                if (f == f && o == o) {
                    long x = (long) floor(o * FLOWMAP_OUTSIDE_BINS), y = (long) floor(f * FLOWMAP_FLOW_BINS);
                    if (x >= FLOWMAP_MIN_OUTSIDE * FLOWMAP_OUTSIDE_BINS && x < FLOWMAP_MAX_OUTSIDE * FLOWMAP_OUTSIDE_BINS &&
                        y >= FLOWMAP_MIN_FLOW * FLOWMAP_FLOW_BINS && y < FLOWMAP_MAX_FLOW * FLOWMAP_FLOW_BINS) {
                        int c = (x - FLOWMAP_MIN_OUTSIDE * FLOWMAP_OUTSIDE_BINS) * FM_NY + (y - FLOWMAP_MIN_FLOW * FLOWMAP_FLOW_BINS);
                        if (fm_sum[c] == 0) fm_order[nfm++] = c;    // first this day: a used bin's sum is > 0
                        fm_sum[c] += heat * 10 / 3600;
                    }
                }
            }
        }

        Pending *p = &pend[have_prev ? 1 : 0];
        p->day = day; p->has_hmax = 0; p->has_fmax = 0;
        Buf *o = &p->body;
        o->n = 0;
        bstr(o, ",\"heat_n\":"); bint(o, heat_n);
        bstr(o, ",\"heat_sum\":"); bnum(o, heat_sum);
        bstr(o, ",\"out_n\":"); bint(o, out_n);
        bstr(o, ",\"out_sum\":"); bnum(o, out_sum);
        bstr(o, ",\"room_n\":"); bint(o, room_n);
        bstr(o, ",\"room_sum\":"); bnum(o, room_sum);
        long hours = n * 10 / 3600;
        bstr(o, ",\"hourly\":[");
        for (long h = 0; h < hours; h++) {
            if (h) bstr(o, ",");
            if (hour_n[h] >= 180) bnum(o, hour_sum[h] / hour_n[h]); else bstr(o, "null");
        }
        bstr(o, "],\"room_hourly\":[");
        for (long h = 0; h < hours; h++) {
            if (h) bstr(o, ",");
            if (rhour_n[h] >= 180) bnum(o, rhour_sum[h] / rhour_n[h]); else bstr(o, "null");
        }
        bstr(o, "],\"sp_h\":");
        if (sp_h_n) bnum(o, sp_h); else bstr(o, "0");    // PHP: int 0 until heat is added
        bstr(o, ",\"sp_hf\":"); bnum(o, sp_hf);
        bstr(o, ",\"sp_ho\":"); bnum(o, sp_ho);
        bstr(o, ",\"sp_hoh\":"); bnum(o, sp_hoh);
        bstr(o, ",\"fm\":[");
        for (long k = 0; k < nfm; k++) {
            int c = fm_order[k];
            if (k) bstr(o, ",");
            bstr(o, "["); bint(o, c / FM_NY + FLOWMAP_MIN_OUTSIDE * FLOWMAP_OUTSIDE_BINS);
            bstr(o, ","); bint(o, c % FM_NY + FLOWMAP_MIN_FLOW * FLOWMAP_FLOW_BINS);
            bstr(o, ","); bnum(o, fm_sum[c]); bstr(o, "]");
            fm_sum[c] = 0;
        }
        bstr(o, "]");

        if (has_events) {
            long bn = tail_n + n;
            double *b[NKEYS];
            for (int k = 0; k < NKEYS; k++) {
                if (!feeds[k].present) { b[k] = NULL; continue; }
                b[k] = buf[k];
            }
            long e0 = tail_n - EVENT_LOOKAHEAD > EVENT_LOOKBACK ? tail_n - EVENT_LOOKAHEAD : EVENT_LOOKBACK;
            scan_events(o, b, bn, day - tail_n * 10, tail_n, tail_n + n, e0, tail_n + n - EVENT_LOOKAHEAD, sp);
            // The tail for the next day: the last TAIL samples
            for (int k = 0; k < NKEYS; k++) if (feeds[k].present) memmove(buf[k], buf[k] + bn - TAIL, TAIL * sizeof(double));
            tail_n = TAIL;
        }

        roll_windows(pend, have_prev ? 2 : 1);
        if (nbins > WINDOW_BINS) {
            memmove(bins, bins + nbins - (WINDOW_BINS - 1), (WINDOW_BINS - 1) * sizeof(Bin));
            nbins = WINDOW_BINS - 1;
        }

        // The previous day has all its windows now
        if (have_prev) {
            print_day(&pend[0]);
            Buf t = pend[0].body; pend[0] = pend[1]; pend[1].body = t;
        }
        have_prev = 1;
    }
    if (have_prev) print_day(&pend[0]);
    return 0;
}
