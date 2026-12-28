import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import 'package:cached_network_image/cached_network_image.dart';
import 'package:intl/intl.dart';
import 'package:table_calendar/table_calendar.dart';
import '../../core/constants/app_colors.dart';
import '../../core/services/api_service.dart';
import '../../core/widgets/app_widgets.dart';
import '../../core/widgets/mobil_widgets.dart';
import '../../providers/auth_provider.dart';
import '../../core/utils/profile_guard.dart';
import '../../providers/booking_provider.dart';
import '../../models/mobil_model.dart';
import '../booking/booking_list_screen.dart';

class BookingFormScreen extends StatefulWidget {
  final MobilModel? initialMobil;
  const BookingFormScreen({super.key, this.initialMobil});
  @override
  State<BookingFormScreen> createState() => _BookingFormScreenState();
}

class _BookingFormScreenState extends State<BookingFormScreen> {
  /// Harus sama dengan BookingService::MIN_LEAD_HOURS di server.
  static const int _minLeadHours = 3;

  final _formKey = GlobalKey<FormState>();

  // Selected car + options
  MobilModel? _selectedMobil;
  List<BookedRange> _bookedDates = [];
  bool        _pakaiSupir   = false;
  DateTime?   _tanggalSewa;
  DateTime?   _tanggalKembali;

  // Booking meta
  int    _asalKota  = 1; // 1=Yogyakarta, 2=Luar Kota
  String _namaKota  = '';
  int    _jaminan   = 1; // 1=KTP+SIM A+Deposit, 2=KTP+Motor+STNK, 3=Dengan Supir

  // Estimate result
  Map<String, dynamic>? _est;
  bool _estimating = false;

  @override
  void initState() {
    super.initState();
    _selectedMobil = widget.initialMobil;
    _bookedDates = widget.initialMobil?.bookedDates ?? [];

    // Pre-fill asal_kota from user profile & muat jadwal booking aktif terbaru untuk kalender.
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _loadBookedDates();
      final user = context.read<AuthProvider>().user;
      if (user != null) {
        final kota = (user.asalKota ?? '').toLowerCase();
        setState(() {
          if (kota == 'yogyakarta') {
            _asalKota = 1;
            _jaminan  = 2;
          } else {
            _asalKota = 2;
            _namaKota = user.asalKota ?? '';
            _jaminan  = 1;
          }
        });
      }
    });
  }

  Future<void> _loadBookedDates() async {
    final m = _selectedMobil;
    if (m == null) return;
    final res = await ApiService.getMobilDetail(m.id);
    if (!mounted || !res.success || res.data == null) return;
    final raw = res.data!['data'];
    if (raw is Map<String, dynamic>) {
      final fresh = MobilModel.fromJson(raw);
      setState(() {
        _selectedMobil = fresh;
        _bookedDates = fresh.bookedDates;
      });
    }
  }

  bool get _jadwalBentrok {
    if (_tanggalSewa == null || _tanggalKembali == null) return false;
    return _bookedDates.any((b) => b.overlaps(_tanggalSewa!, _tanggalKembali!));
  }

  Future<void> _pickDate(bool isSewa) async {
    final now = DateTime.now();
    final minDateTime = isSewa
        ? now.add(const Duration(hours: _minLeadHours))
        : (_tanggalSewa ?? now).add(const Duration(hours: 1));
    final initial = isSewa
        ? (_tanggalSewa ?? minDateTime)
        : (_tanggalKembali ?? (_tanggalSewa ?? now).add(const Duration(days: 1)));

    final combined = await showModalBottomSheet<DateTime>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (_) => _JadwalPickerSheet(
        title: isSewa ? 'Pilih Tanggal & Jam Sewa' : 'Pilih Tanggal & Jam Kembali',
        minDateTime: minDateTime,
        initialDateTime: initial.isBefore(minDateTime) ? minDateTime : initial,
        bookedDates: _bookedDates,
      ),
    );

    if (combined == null || !mounted) return;

    setState(() {
      if (isSewa) {
        _tanggalSewa = combined;
        _tanggalKembali = null;
        _est = null;
      } else {
        _tanggalKembali = combined;
        _est = null;
      }
    });
  }

  Future<void> _estimate() async {
    if (_selectedMobil == null || _tanggalSewa == null || _tanggalKembali == null) return;
    setState(() => _estimating = true);

    await context.read<BookingProvider>().fetchEstimate([{
      'mobil_id':        _selectedMobil!.id,
      'tanggal_sewa':    _fmt(_tanggalSewa!),
      'tanggal_kembali': _fmt(_tanggalKembali!),
      'pakai_supir':     _pakaiSupir ? 1 : 0,
    }], jaminan: _jaminan);
    if (!mounted) return;

    setState(() {
      _estimating = false;
    });
    // pull estimate data from provider
    _est = context.read<BookingProvider>().estimateData;
    setState(() {});
  }

  String _fmt(DateTime dt) => DateFormat('yyyy-MM-dd HH:mm:ss').format(dt);

  Future<void> _submit() async {
    if (!await ensureProfileComplete(context) || !mounted) return;
    if (!_formKey.currentState!.validate()) return;
    if (_selectedMobil == null) { _showSnack('Pilih mobil terlebih dahulu'); return; }
    if (_tanggalSewa == null)   { _showSnack('Pilih tanggal sewa');           return; }
    if (_tanggalKembali == null){ _showSnack('Pilih tanggal kembali');         return; }
    if (_tanggalSewa!.isBefore(DateTime.now().add(const Duration(hours: _minLeadHours)))) {
      _showSnack('Tanggal sewa minimal $_minLeadHours jam dari sekarang'); return;
    }
    if (!_tanggalKembali!.isAfter(_tanggalSewa!)) { _showSnack('Tanggal kembali harus setelah tanggal sewa'); return; }
    if (_jadwalBentrok) { _showSnack('Jadwal yang dipilih bentrok dengan pesanan lain. Pilih tanggal di luar jadwal terisi.'); return; }
    if (_asalKota == 2 && _namaKota.isEmpty) { _showSnack('Masukkan nama kota asal'); return; }

    final payload = {
      'asal_kota': _asalKota,
      'nama_kota': _asalKota == 2 ? _namaKota : null,
      'jaminan':   _jaminan,
      'mobils': [{
        'mobil_id':        _selectedMobil!.id,
        'tanggal_sewa':    _fmt(_tanggalSewa!),
        'tanggal_kembali': _fmt(_tanggalKembali!),
        'pakai_supir':     _pakaiSupir ? 1 : 0,
      }],
    };

    final booking = await context.read<BookingProvider>().createBooking(payload);
    if (!mounted) return;

    if (booking != null) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
        content: Text('Booking berhasil! Segera bayar DP.'),
        backgroundColor: AppColors.success,
      ));
      Navigator.of(context).pushAndRemoveUntil(
        MaterialPageRoute(builder: (_) => const BookingListScreen()), (r) => r.isFirst);
    } else {
      final prov = context.read<BookingProvider>();
      if (prov.errorCode == 'INCOMPLETE_PROFILE') {
        // Profil di server belum lengkap walau data lokal terlihat lengkap: sinkronkan lalu arahkan.
        await context.read<AuthProvider>().refreshMe();
        if (!mounted) return;
        await ensureProfileComplete(context);
        return;
      }
      _showSnack(prov.error);
    }
  }

  void _showSnack(String msg) {
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(
      content: Text(msg), backgroundColor: AppColors.error,
    ));
  }

  @override
  Widget build(BuildContext context) {
    final gutter = screenGutter(context);
    final t = GoogleFonts.plusJakartaSans;

    return Scaffold(
      backgroundColor: AppColors.bg,
      body: SafeArea(
        bottom: false,
        child: ContentWidth(
          max: 720,
          child: Column(
            children: [
              const ScreenHeader('Form Pemesanan'),
              Expanded(
                child: Form(
                  key: _formKey,
                  child: ListView(
                    padding: EdgeInsets.fromLTRB(gutter, 8, gutter, 24),
                    children: [
                      // ── Mobil terpilih ────────────────────────
                      if (_selectedMobil != null) _SelectedCarCard(mobil: _selectedMobil!),
                      const SizedBox(height: 20),

                      // ── Jadwal ────────────────────────────────
                      const SectionLabel('Jadwal Sewa'),
                      Row(children: [
                        Expanded(child: _DatePicker(
                          label: 'Tanggal sewa',
                          value: _tanggalSewa,
                          onTap: () => _pickDate(true),
                          icon:  Icons.calendar_today_outlined,
                        )),
                        const SizedBox(width: 12),
                        Expanded(child: _DatePicker(
                          label:   'Tanggal kembali',
                          value:   _tanggalKembali,
                          onTap:   () => _pickDate(false),
                          icon:    Icons.event_available_outlined,
                          enabled: _tanggalSewa != null,
                        )),
                      ]),
                      Padding(
                        padding: const EdgeInsets.only(top: 8, left: 4),
                        child: Text('Waktu sewa minimal $_minLeadHours jam dari sekarang.',
                            style: t(fontSize: 12, color: AppColors.muted)),
                      ),
                      if (_bookedDates.isNotEmpty) ...[
                        const SizedBox(height: 12),
                        Container(
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: _jadwalBentrok
                                ? AppColors.error.withValues(alpha: 0.08)
                                : const Color(0xFFFFF8EB),
                            borderRadius: BorderRadius.circular(14),
                            border: Border.all(
                              color: _jadwalBentrok
                                  ? AppColors.error.withValues(alpha: 0.35)
                                  : const Color(0xFFF3D59B),
                            ),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(children: [
                                Icon(
                                  _jadwalBentrok ? Icons.error_outline_rounded : Icons.event_busy_outlined,
                                  size: 16,
                                  color: _jadwalBentrok ? AppColors.error : const Color(0xFFB45309),
                                ),
                                const SizedBox(width: 6),
                                Expanded(
                                  child: Text(
                                    _jadwalBentrok
                                        ? 'Jadwal yang dipilih bentrok dengan booking lain!'
                                        : 'Jadwal yang sudah dibooking pada unit ini:',
                                    style: t(
                                      fontSize: 12,
                                      fontWeight: FontWeight.w700,
                                      color: _jadwalBentrok ? AppColors.error : const Color(0xFF92400E),
                                    ),
                                  ),
                                ),
                              ]),
                              const SizedBox(height: 6),
                              ..._bookedDates.map((b) => Padding(
                                    padding: const EdgeInsets.only(top: 2),
                                    child: Text(
                                      '• ${DateFormat('d MMM yyyy, HH:mm').format(b.start)}  –  ${DateFormat('d MMM yyyy, HH:mm').format(b.end)}',
                                      style: t(
                                        fontSize: 11.5,
                                        fontWeight: FontWeight.w500,
                                        color: _jadwalBentrok ? AppColors.error : const Color(0xFF78350F),
                                      ),
                                    ),
                                  )),
                            ],
                          ),
                        ),
                      ],
                      const SizedBox(height: 20),

                      // ── Sopir ─────────────────────────────────
                      const SectionLabel('Opsi Sopir'),
                      SoftCard(
                        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
                        child: SwitchListTile(
                          contentPadding: EdgeInsets.zero,
                          title: Text('Pakai sopir', style: t(fontSize: 14, fontWeight: FontWeight.w600, color: AppColors.ink)),
                          subtitle: Text(
                            '${rp(_pakaiSupir ? (_selectedMobil?.hargaAllIn ?? 0) : (_selectedMobil?.hargaSewa ?? 0))} / hari',
                            style: t(fontSize: 12, color: AppColors.muted),
                          ),
                          value: _pakaiSupir,
                          onChanged: (v) => setState(() {
                            _pakaiSupir = v;
                            // Sewa dengan sopir cukup 1 opsi jaminan otomatis: KTP, Motor & STNK (tanpa deposit).
                            _jaminan = v ? 2 : (_asalKota == 1 ? 2 : 1);
                            _est = null;
                          }),
                          activeThumbColor: Colors.white,
                          activeTrackColor: AppColors.primary,
                          inactiveThumbColor: Colors.white,
                          inactiveTrackColor: AppColors.hint,
                          trackOutlineColor: const WidgetStatePropertyAll(Colors.transparent),
                        ),
                      ),
                      const SizedBox(height: 20),

                      // ── Asal kota ─────────────────────────────
                      const SectionLabel('Asal Kota'),
                      Row(children: [
                        Expanded(child: ChoiceTile(
                          title: 'Yogyakarta', selected: _asalKota == 1,
                          onTap: () => setState(() { _asalKota = 1; _jaminan = 2; }),
                        )),
                        const SizedBox(width: 12),
                        Expanded(child: ChoiceTile(
                          title: 'Luar Kota', selected: _asalKota == 2,
                          onTap: () => setState(() { _asalKota = 2; _jaminan = _pakaiSupir ? 2 : 1; }),
                        )),
                      ]),
                      if (_asalKota == 2) ...[
                        const SizedBox(height: 12),
                        TextFormField(
                          initialValue: _namaKota,
                          style: t(fontSize: 14, fontWeight: FontWeight.w500, color: AppColors.ink),
                          onChanged: (v) => _namaKota = v,
                          decoration: const InputDecoration(
                            hintText: 'Nama kota asal',
                            prefixIcon: Icon(Icons.location_city_outlined, size: 20, color: AppColors.hint),
                          ),
                        ),
                      ],
                      const SizedBox(height: 20),

                      // ── Jaminan ───────────────────────────────
                      const SectionLabel('Jaminan'),
                      if (_pakaiSupir) ...[
                        ChoiceTile(
                          title: 'KTP, Motor & STNK',
                          selected: true,
                          onTap: () => setState(() { _jaminan = 2; }),
                        ),
                        Padding(
                          padding: const EdgeInsets.only(top: 8, left: 4),
                          child: Text(
                            'Untuk sewa dengan sopir, jaminan cukup KTP, STNK, atau motor (otomatis dipilih, tanpa deposit uang).',
                            style: t(fontSize: 12, color: AppColors.muted),
                          ),
                        ),
                      ] else ...[
                        Row(children: [
                          Expanded(child: ChoiceTile(
                            title: 'KTP, SIM A & Deposit', selected: _jaminan == 1,
                            onTap: () => setState(() { _jaminan = 1; _est = null; }),
                          )),
                          const SizedBox(width: 10),
                          Expanded(child: ChoiceTile(
                            title: 'KTP, Motor & STNK', selected: _jaminan == 2,
                            onTap: () => setState(() { _jaminan = 2; _est = null; }),
                          )),
                        ]),
                        if (_jaminan == 1 && (_selectedMobil?.masterMobil?.tipe?.nominalDeposit ?? 0) > 0)
                          Padding(
                            padding: const EdgeInsets.only(top: 8, left: 4),
                            child: Text(
                              'Deposit jaminan: ${rp(_selectedMobil!.masterMobil!.tipe!.nominalDeposit)} (dibayar lewat aplikasi & dikembalikan setelah sewa selesai).',
                              style: t(fontSize: 12, color: AppColors.muted),
                            ),
                          ),
                      ],
                      const SizedBox(height: 24),

                      // ── Estimasi ──────────────────────────────
                      if (_tanggalSewa != null && _tanggalKembali != null && _selectedMobil != null) ...[
                        SecondaryButton(
                          onPressed: _estimating ? null : _estimate,
                          child: Row(mainAxisAlignment: MainAxisAlignment.center, children: [
                            _estimating
                                ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2.2))
                                : const Icon(Icons.calculate_outlined, size: 20, color: AppColors.primary),
                            const SizedBox(width: 10),
                            Text(_estimating ? 'Menghitung...' : 'Hitung Estimasi Harga',
                                style: t(fontSize: 14, fontWeight: FontWeight.w600, color: AppColors.ink)),
                          ]),
                        ),
                        const SizedBox(height: 16),
                      ],
                      if (_est != null) _EstimateCard(estimate: _est!),
                    ],
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
      bottomNavigationBar: BottomActionBar(
        child: Consumer<BookingProvider>(
          builder: (_, prov, __) => PrimaryButton(
            label: 'Konfirmasi Pemesanan',
            loading: prov.isLoading,
            onPressed: _submit,
          ),
        ),
      ),
    );
  }
}

// ── Sub-widgets ─────────────────────────────────────────────

class _SelectedCarCard extends StatelessWidget {
  final MobilModel mobil;
  const _SelectedCarCard({required this.mobil});

  @override
  Widget build(BuildContext context) {
    final t = GoogleFonts.plusJakartaSans;
    return SoftCard(
      padding: const EdgeInsets.all(12),
      child: Row(children: [
        ClipRRect(
          borderRadius: BorderRadius.circular(14),
          child: SizedBox(
            width: 84, height: 64,
            child: mobil.primaryImage.isNotEmpty
                ? CachedNetworkImage(imageUrl: mobil.primaryImage, fit: BoxFit.cover,
                    placeholder: (_, __) => const FotoKosong(), errorWidget: (_, __, ___) => const FotoKosong())
                : const FotoKosong(),
          ),
        ),
        const SizedBox(width: 14),
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(mobil.masterMobil?.nama ?? mobil.merk, maxLines: 1, overflow: TextOverflow.ellipsis,
                style: t(fontSize: 15, fontWeight: FontWeight.w700, color: AppColors.ink)),
            const SizedBox(height: 2),
            Text(mobil.platNomor, style: t(fontSize: 12, color: AppColors.muted)),
            const SizedBox(height: 4),
            Text('${rp(mobil.hargaSewa)} / hari', style: t(fontSize: 13, fontWeight: FontWeight.w800, color: AppColors.ink)),
          ]),
        ),
      ]),
    );
  }
}

class _DatePicker extends StatelessWidget {
  final String label;
  final DateTime? value;
  final VoidCallback onTap;
  final IconData icon;
  final bool enabled;
  const _DatePicker({required this.label, required this.value, required this.onTap, required this.icon, this.enabled = true});

  @override
  Widget build(BuildContext context) {
    final t = GoogleFonts.plusJakartaSans;
    return Semantics(
      button: true,
      enabled: enabled,
      label: label,
      child: GestureDetector(
        onTap: enabled ? onTap : null,
        child: Opacity(
          opacity: enabled ? 1 : 0.55,
          child: Container(
            constraints: const BoxConstraints(minHeight: 84),
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: AppColors.surface,
              borderRadius: BorderRadius.circular(18),
              border: Border.all(color: value != null ? AppColors.primary : AppColors.line, width: value != null ? 1.5 : 1),
            ),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Row(children: [
                Icon(icon, size: 15, color: AppColors.muted),
                const SizedBox(width: 6),
                Flexible(child: Text(label, style: t(fontSize: 11, fontWeight: FontWeight.w500, color: AppColors.muted))),
              ]),
              const SizedBox(height: 6),
              value != null
                  ? Text(DateFormat('dd MMM yyyy\nHH:mm').format(value!),
                      style: t(fontSize: 13, height: 1.3, fontWeight: FontWeight.w700, color: AppColors.ink))
                  : Text('Pilih tanggal', style: t(fontSize: 13, color: AppColors.hint)),
            ]),
          ),
        ),
      ),
    );
  }
}

class _EstimateCard extends StatelessWidget {
  final Map<String, dynamic> estimate;
  const _EstimateCard({required this.estimate});

  @override
  Widget build(BuildContext context) {
    final t       = GoogleFonts.plusJakartaSans;
    final total   = estimate['total'] as int? ?? 0;
    final dp      = estimate['uang_muka'] as int? ?? 0;
    final deposit = estimate['nominal_deposit'] as int? ?? 0;
    return SoftCard(
      color: AppColors.primarySoft,
      padding: const EdgeInsets.all(18),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Row(children: [
          const Icon(Icons.receipt_long_outlined, color: AppColors.primary, size: 18),
          const SizedBox(width: 8),
          Text('Estimasi Biaya', style: t(fontSize: 14, fontWeight: FontWeight.w700, color: AppColors.primary)),
        ]),
        const SizedBox(height: 14),
        _EstRow('Total sewa', rp(total)),
        const SizedBox(height: 8),
        _EstRow('DP (50%)', rp(dp)),
        if (deposit > 0) ...[
          const SizedBox(height: 8),
          _EstRow('Deposit jaminan', rp(deposit)),
        ],
        const Divider(height: 24, color: AppColors.line),
        _EstRow('Sisa pelunasan', rp(total - dp), bold: true),
      ]),
    );
  }
}

class _EstRow extends StatelessWidget {
  final String label, value;
  final bool bold;
  const _EstRow(this.label, this.value, {this.bold = false});

  @override
  Widget build(BuildContext context) {
    const t = GoogleFonts.plusJakartaSans;
    return Row(mainAxisAlignment: MainAxisAlignment.spaceBetween, children: [
      Text(label, style: t(fontSize: 13, color: AppColors.muted)),
      Text(value, style: t(fontSize: bold ? 15 : 13, fontWeight: bold ? FontWeight.w800 : FontWeight.w600, color: AppColors.ink)),
    ]);
  }
}

/// Bottom sheet pemilih tanggal (kalender visual bertanda tanggal sudah dibooking)
/// + pemilih jam simpel berupa tombol jam (06:00–22:00), menggantikan jam jarum bulat.
class _JadwalPickerSheet extends StatefulWidget {
  final String title;
  final DateTime minDateTime;
  final DateTime initialDateTime;
  final List<BookedRange> bookedDates;

  const _JadwalPickerSheet({
    required this.title,
    required this.minDateTime,
    required this.initialDateTime,
    required this.bookedDates,
  });

  @override
  State<_JadwalPickerSheet> createState() => _JadwalPickerSheetState();
}

class _JadwalPickerSheetState extends State<_JadwalPickerSheet> {
  static const List<int> _hours = [
    6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22
  ];

  late DateTime _firstDay;
  late DateTime _lastDay;
  late DateTime _focusedDay;
  late DateTime _selectedDay;
  int? _selectedHour;

  @override
  void initState() {
    super.initState();
    final min = widget.minDateTime;
    _firstDay = DateTime(min.year, min.month, min.day);
    _lastDay = DateTime.now().add(const Duration(days: 365));

    var startDay = DateTime(
      widget.initialDateTime.year,
      widget.initialDateTime.month,
      widget.initialDateTime.day,
    );
    if (startDay.isBefore(_firstDay)) startDay = _firstDay;
    if (startDay.isAfter(_lastDay)) startDay = _lastDay;

    // Jika pada hari awal tidak ada jam tersedia lagi (mis. sudah malam), pindah ke besok.
    if (_firstValidHour(startDay) == null) {
      final besok = startDay.add(const Duration(days: 1));
      if (!besok.isAfter(_lastDay)) startDay = besok;
    }

    _selectedDay = startDay;
    _focusedDay = startDay;

    final initHour = widget.initialDateTime.hour;
    _selectedHour = _isHourSelectable(startDay, initHour)
        ? initHour
        : _firstValidHour(startDay);
  }

  bool _isDayBooked(DateTime day) => widget.bookedDates.any((b) => b.coversDay(day));

  bool _isHourBooked(DateTime day, int hour) {
    final dt = DateTime(day.year, day.month, day.day, hour);
    return widget.bookedDates.any((b) => b.containsInstant(dt));
  }

  bool _isHourSelectable(DateTime day, int hour) {
    final dt = DateTime(day.year, day.month, day.day, hour);
    if (dt.isBefore(widget.minDateTime)) return false;
    if (_isHourBooked(day, hour)) return false;
    return true;
  }

  int? _firstValidHour(DateTime day) {
    for (final h in _hours) {
      if (_isHourSelectable(day, h)) return h;
    }
    return null;
  }

  @override
  Widget build(BuildContext context) {
    const t = GoogleFonts.plusJakartaSans;
    final maxH = MediaQuery.sizeOf(context).height * 0.88;

    return Container(
      constraints: BoxConstraints(maxHeight: maxH),
      decoration: const BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.vertical(top: Radius.circular(28)),
      ),
      child: SafeArea(
        top: false,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const SizedBox(height: 10),
            Container(
              width: 40,
              height: 4,
              decoration: BoxDecoration(color: AppColors.line, borderRadius: BorderRadius.circular(99)),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 14, 12, 4),
              child: Row(
                children: [
                  Expanded(
                    child: Text(
                      widget.title,
                      style: t(fontSize: 16.5, fontWeight: FontWeight.w800, color: AppColors.ink),
                    ),
                  ),
                  IconButton(
                    onPressed: () => Navigator.pop(context),
                    icon: const Icon(Icons.close_rounded, color: AppColors.muted),
                  ),
                ],
              ),
            ),
            Flexible(
              child: SingleChildScrollView(
                padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    // ── Kalender Bulanan ─────────────────────────────
                    TableCalendar(
                      firstDay: _firstDay,
                      lastDay: _lastDay,
                      focusedDay: _focusedDay,
                      availableCalendarFormats: const {CalendarFormat.month: 'Bulan'},
                      headerStyle: HeaderStyle(
                        formatButtonVisible: false,
                        titleCentered: true,
                        titleTextStyle: t(fontSize: 14.5, fontWeight: FontWeight.w700, color: AppColors.ink),
                        leftChevronIcon: const Icon(Icons.chevron_left_rounded, color: AppColors.ink),
                        rightChevronIcon: const Icon(Icons.chevron_right_rounded, color: AppColors.ink),
                      ),
                      daysOfWeekStyle: DaysOfWeekStyle(
                        weekdayStyle: t(fontSize: 12, fontWeight: FontWeight.w600, color: AppColors.muted),
                        weekendStyle: t(fontSize: 12, fontWeight: FontWeight.w600, color: AppColors.muted),
                      ),
                      selectedDayPredicate: (day) => isSameDay(day, _selectedDay),
                      onDaySelected: (selected, focused) {
                        setState(() {
                          _selectedDay = DateTime(selected.year, selected.month, selected.day);
                          _focusedDay = focused;
                          if (_selectedHour == null || !_isHourSelectable(_selectedDay, _selectedHour!)) {
                            _selectedHour = _firstValidHour(_selectedDay);
                          }
                        });
                      },
                      onPageChanged: (focused) => _focusedDay = focused,
                      calendarBuilders: CalendarBuilders(
                        defaultBuilder: (ctx, day, focusedDay) {
                          final booked = _isDayBooked(day);
                          return Container(
                            margin: const EdgeInsets.all(4),
                            decoration: BoxDecoration(
                              color: booked ? AppColors.error.withValues(alpha: 0.12) : null,
                              shape: BoxShape.circle,
                            ),
                            alignment: Alignment.center,
                            child: Column(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                Text(
                                  '${day.day}',
                                  style: t(
                                    fontSize: 13,
                                    fontWeight: booked ? FontWeight.w700 : FontWeight.w500,
                                    color: booked ? AppColors.error : AppColors.ink,
                                  ),
                                ),
                                if (booked)
                                  Container(
                                    width: 4,
                                    height: 4,
                                    margin: const EdgeInsets.only(top: 1),
                                    decoration: const BoxDecoration(color: AppColors.error, shape: BoxShape.circle),
                                  ),
                              ],
                            ),
                          );
                        },
                        todayBuilder: (ctx, day, focusedDay) {
                          final booked = _isDayBooked(day);
                          return Container(
                            margin: const EdgeInsets.all(4),
                            decoration: BoxDecoration(
                              color: booked
                                  ? AppColors.error.withValues(alpha: 0.14)
                                  : AppColors.primarySoft,
                              shape: BoxShape.circle,
                              border: Border.all(
                                color: booked ? AppColors.error : AppColors.primary,
                                width: 1.2,
                              ),
                            ),
                            alignment: Alignment.center,
                            child: Text(
                              '${day.day}',
                              style: t(
                                fontSize: 13,
                                fontWeight: FontWeight.w700,
                                color: booked ? AppColors.error : AppColors.primary,
                              ),
                            ),
                          );
                        },
                        selectedBuilder: (ctx, day, focusedDay) {
                          return Container(
                            margin: const EdgeInsets.all(4),
                            decoration: const BoxDecoration(
                              color: AppColors.primary,
                              shape: BoxShape.circle,
                            ),
                            alignment: Alignment.center,
                            child: Text(
                              '${day.day}',
                              style: t(fontSize: 13.5, fontWeight: FontWeight.w800, color: Colors.white),
                            ),
                          );
                        },
                      ),
                    ),

                    // ── Legenda warna kalender ───────────────────────
                    Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 6),
                      child: Row(children: [
                        _LegendDot(color: AppColors.error.withValues(alpha: 0.25), border: AppColors.error, label: 'Ada jadwal booking'),
                        const SizedBox(width: 14),
                        const _LegendDot(color: AppColors.primary, border: AppColors.primary, label: 'Tanggal dipilih'),
                      ]),
                    ),
                    const Divider(height: 20, color: AppColors.line),

                    // ── Pilih Jam Simpel (Chip Grid 06:00 - 22:00) ───
                    Padding(
                      padding: const EdgeInsets.only(left: 4, bottom: 10),
                      child: Text(
                        'Pilih Jam (${DateFormat('d MMM yyyy').format(_selectedDay)})',
                        style: t(fontSize: 13.5, fontWeight: FontWeight.w700, color: AppColors.ink),
                      ),
                    ),
                    Wrap(
                      spacing: 8,
                      runSpacing: 8,
                      children: _hours.map((h) {
                        final booked = _isHourBooked(_selectedDay, h);
                        final selectable = _isHourSelectable(_selectedDay, h);
                        final selected = _selectedHour == h;
                        final label = '${h.toString().padLeft(2, '0')}:00';

                        return GestureDetector(
                          onTap: selectable ? () => setState(() => _selectedHour = h) : null,
                          child: Container(
                            width: 66,
                            padding: const EdgeInsets.symmetric(vertical: 10),
                            alignment: Alignment.center,
                            decoration: BoxDecoration(
                              color: selected
                                  ? AppColors.primary
                                  : (booked
                                      ? AppColors.error.withValues(alpha: 0.1)
                                      : (selectable ? AppColors.surfaceAlt : AppColors.bg)),
                              borderRadius: BorderRadius.circular(12),
                              border: Border.all(
                                color: selected
                                    ? AppColors.primary
                                    : (booked ? AppColors.error.withValues(alpha: 0.4) : AppColors.line),
                              ),
                            ),
                            child: Text(
                              label,
                              style: t(
                                fontSize: 12.5,
                                fontWeight: selected ? FontWeight.w800 : FontWeight.w600,
                                color: selected
                                    ? Colors.white
                                    : (booked
                                        ? AppColors.error
                                        : (selectable ? AppColors.ink : AppColors.hint)),
                              ),
                            ),
                          ),
                        );
                      }).toList(),
                    ),
                    if (_selectedHour == null)
                      Padding(
                        padding: const EdgeInsets.only(top: 10, left: 4),
                        child: Text(
                          'Semua jam pada tanggal ini sudah terisi atau kurang dari 3 jam lagi. Silakan pilih tanggal lain.',
                          style: t(fontSize: 12, color: AppColors.error),
                        ),
                      ),
                    const SizedBox(height: 18),
                    SizedBox(
                      width: double.infinity,
                      child: PrimaryButton(
                        label: _selectedHour == null
                            ? 'Pilih Tanggal Lain'
                            : 'Pakai ${DateFormat('d MMM').format(_selectedDay)}, ${_selectedHour!.toString().padLeft(2, '0')}:00',
                        onPressed: _selectedHour == null
                            ? null
                            : () {
                                Navigator.pop(
                                  context,
                                  DateTime(_selectedDay.year, _selectedDay.month, _selectedDay.day, _selectedHour!),
                                );
                              },
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _LegendDot extends StatelessWidget {
  final Color color;
  final Color border;
  final String label;
  const _LegendDot({required this.color, required this.border, required this.label});

  @override
  Widget build(BuildContext context) {
    const t = GoogleFonts.plusJakartaSans;
    return Row(mainAxisSize: MainAxisSize.min, children: [
      Container(
        width: 10,
        height: 10,
        decoration: BoxDecoration(color: color, shape: BoxShape.circle, border: Border.all(color: border)),
      ),
      const SizedBox(width: 6),
      Text(label, style: t(fontSize: 11.5, color: AppColors.muted)),
    ]);
  }
}
