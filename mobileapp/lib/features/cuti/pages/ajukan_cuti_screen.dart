import 'package:flutter/material.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/azra_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/azra_widgets.dart';
import '../widgets/multi_date_picker_dialog.dart';

class AjukanCutiScreen extends StatefulWidget {
  final ApiClient api;
  final int usedLeaveDays;
  final List<dynamic> blockedRanges;
  final String? doctorName;
  final String? doctorSpecialty;

  const AjukanCutiScreen({
    super.key,
    required this.api,
    required this.usedLeaveDays,
    required this.blockedRanges,
    this.doctorName,
    this.doctorSpecialty,
  });

  @override
  State<AjukanCutiScreen> createState() => _AjukanCutiScreenState();
}

class _AjukanCutiScreenState extends State<AjukanCutiScreen> {
  String _dateMode = 'range';
  DateTime? _startDate;
  DateTime? _endDate;
  final List<DateTime> _selectedDates = [];
  String _category = '';
  final _customReasonCtrl = TextEditingController();

  List<Map<String, dynamic>> _sameKsmDoctors = [];
  int? _poliDoctorId;
  String? _poliDoctorName;
  int? _igdDoctorId;
  String? _igdDoctorName;
  int? _visiteDoctorId;
  String? _visiteDoctorName;
  bool _submitting = false;

  @override
  void initState() {
    super.initState();
    _loadDoctors();
  }

  @override
  void dispose() {
    _customReasonCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadDoctors() async {
    try {
      final res = await widget.api.get('/doctor/leaves/replacement-doctors');
      if (!mounted) return;
      setState(() {
        _sameKsmDoctors = (res['data'] as List<dynamic>? ?? [])
            .map((e) => e as Map<String, dynamic>)
            .toList();
      });
    } catch (_) {
      // Optional replacement doctors
    }
  }

  String _ymd(DateTime d) {
    final m = d.month.toString().padLeft(2, '0');
    final day = d.day.toString().padLeft(2, '0');
    return '${d.year}-$m-$day';
  }

  bool _isBlocked(DateTime d) {
    final s = _ymd(d);
    return widget.blockedRanges.any((r) {
      final map = r as Map<String, dynamic>;
      final dates = map['dates'];
      if (dates is List && dates.isNotEmpty) {
        return dates.any((e) => e.toString() == s);
      }
      return s.compareTo(map['start'].toString()) >= 0 && s.compareTo(map['end'].toString()) <= 0;
    });
  }

  bool _rangeOverlaps(DateTime start, DateTime end) {
    final s = _ymd(start);
    final e = _ymd(end);
    return widget.blockedRanges.any((r) {
      final map = r as Map<String, dynamic>;
      final dates = map['dates'];
      if (dates is List && dates.isNotEmpty) {
        return dates.any((item) {
          final ds = item.toString();
          return ds.compareTo(s) >= 0 && ds.compareTo(e) <= 0;
        });
      }
      return map['start'].toString().compareTo(e) <= 0 && map['end'].toString().compareTo(s) >= 0;
    });
  }

  DateTime? _firstAvailableDate(DateTime from, DateTime last, bool Function(DateTime) isAllowed) {
    var d = DateTime(from.year, from.month, from.day);
    final end = DateTime(last.year, last.month, last.day);
    while (!d.isAfter(end)) {
      if (isAllowed(d)) return d;
      d = d.add(const Duration(days: 1));
    }
    return null;
  }

  Future<void> _pickIndividualDate() async {
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final lastDate = DateTime(today.year + 2);

    final pickedList = await showAzraMultiDatePickerDialog(
      context: context,
      initialDates: _selectedDates,
      firstDate: today,
      lastDate: lastDate,
      isBlocked: _isBlocked,
    );
    if (pickedList == null) return;
    setState(() {
      _selectedDates
        ..clear()
        ..addAll(pickedList)
        ..sort((a, b) => a.compareTo(b));
    });
  }

  Future<void> _pickStartDate() async {
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final lastDate = DateTime(today.year + 2);
    final candidate = (_startDate != null && !_startDate!.isBefore(today)) ? _startDate! : today;
    final initial = _firstAvailableDate(candidate, lastDate, (d) => !_isBlocked(d))
        ?? _firstAvailableDate(today, lastDate, (d) => !_isBlocked(d));

    if (initial == null) {
      showAzraSnack(context, 'Tidak ada tanggal tersedia yang dapat dipilih.', isError: true);
      return;
    }

    final picked = await showAzraSingleDatePickerDialog(
      context: context,
      title: '1. Tanggal Mulai',
      initialDate: initial,
      firstDate: today,
      lastDate: lastDate,
      isBlocked: _isBlocked,
    );
    if (picked == null) return;
    setState(() {
      _startDate = picked;
      if (_endDate != null && (_endDate!.isBefore(picked) || _rangeOverlaps(picked, _endDate!))) {
        _endDate = null;
        _category = '';
      }
    });
  }

  Future<void> _pickEndDate() async {
    if (_startDate == null) return;
    final start = _startDate!;
    final lastDate = DateTime(start.year + 2);
    final candidate = (_endDate != null && !_endDate!.isBefore(start)) ? _endDate! : start;
    final initial = _firstAvailableDate(candidate, lastDate, (d) => !_rangeOverlaps(start, d))
        ?? _firstAvailableDate(start, lastDate, (d) => !_rangeOverlaps(start, d));

    if (initial == null) {
      showAzraSnack(context, 'Tidak ada tanggal selesai yang tersedia.', isError: true);
      return;
    }

    final picked = await showAzraSingleDatePickerDialog(
      context: context,
      title: '2. Tanggal Selesai',
      initialDate: initial,
      firstDate: start,
      lastDate: lastDate,
      isBlocked: (day) => _rangeOverlaps(start, day),
    );
    if (picked == null) return;
    setState(() => _endDate = picked);
  }

  Future<void> _pickDoctor(String title, ValueChanged<Map<String, dynamic>?> onPicked) async {
    final searchCtrl = TextEditingController();
    final selected = await showModalBottomSheet<Map<String, dynamic>?>(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) {
          final q = searchCtrl.text.trim().toLowerCase();
          final filtered = _sameKsmDoctors
              .where((d) => q.isEmpty || (d['full_name']?.toString().toLowerCase().contains(q) ?? false))
              .toList();
          return Padding(
            padding: EdgeInsets.only(bottom: MediaQuery.of(ctx).viewInsets.bottom),
            child: SizedBox(
              height: 420,
              child: Column(
                children: [
                  Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(title, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15)),
                        const SizedBox(height: 10),
                        TextField(
                          controller: searchCtrl,
                          onChanged: (_) => setSheetState(() {}),
                          decoration: const InputDecoration(
                            hintText: 'Cari nama dokter satu KSM...',
                            prefixIcon: Icon(Icons.search, size: 18),
                          ),
                        ),
                      ],
                    ),
                  ),
                  Expanded(
                    child: ListView.separated(
                      itemCount: filtered.length + 1,
                      separatorBuilder: (_, _) => const Divider(height: 1),
                      itemBuilder: (_, idx) {
                        if (idx == 0) {
                          return ListTile(
                            title: const Text('- (Tidak memilih pengganti)', style: TextStyle(fontSize: 13, color: Color(0xFF64748B))),
                            onTap: () => Navigator.pop(ctx, {'_clear': true}),
                          );
                        }
                        final d = filtered[idx - 1];
                        return ListTile(
                          title: Text(d['full_name']?.toString() ?? '-', style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600)),
                          subtitle: Text(d['ksm_name']?.toString() ?? '-', style: const TextStyle(fontSize: 11)),
                          onTap: () => Navigator.pop(ctx, d),
                        );
                      },
                    ),
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );
    if (selected == null) return;
    if (selected['_clear'] == true) {
      onPicked(null);
    } else {
      onPicked(selected);
    }
  }

  Future<void> _submit() async {
    final hasDates = _dateMode == 'dates' ? _selectedDates.isNotEmpty : (_startDate != null && _endDate != null);
    if (!hasDates || _category.isEmpty || _submitting) return;
    if (_category == 'lainnya' && _customReasonCtrl.text.trim().length < 3) {
      showAzraSnack(context, 'Tuliskan alasan cuti minimal 3 karakter.', isError: true);
      return;
    }

    final confirmed = await showAzraConfirmDialog(
      context: context,
      title: 'Konfirmasi Pengajuan Cuti',
      message: 'Apakah Anda yakin data pengajuan cuti sudah benar?',
      confirmText: 'Ya, Kirim',
      cancelText: 'Periksa Lagi',
    );
    if (!confirmed || !mounted) return;

    setState(() => _submitting = true);
    try {
      await widget.api.post('/doctor/leaves', body: {
        'date_mode': _dateMode,
        if (_dateMode == 'dates')
          'selected_dates': _selectedDates.map(_ymd).toList()
        else ...{
          'start_date': _ymd(_startDate!),
          'end_date': _ymd(_endDate!),
        },
        'leave_reason_category': _category,
        if (_category == 'lainnya') 'custom_leave_reason': _customReasonCtrl.text.trim(),
        if (_poliDoctorId != null) 'poli_replacement_doctor_id': _poliDoctorId,
        if (_igdDoctorId != null) 'igd_replacement_doctor_id': _igdDoctorId,
        if (_visiteDoctorId != null) 'visite_replacement_doctor_id': _visiteDoctorId,
      });
      if (!mounted) return;
      showAzraSnack(context, 'Pengajuan cuti berhasil dikirim.');
      Navigator.pop(context, true);
    } catch (e) {
      if (mounted) showAzraSnack(context, e.toString(), isError: true);
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  Widget _requiredLabel(String text) {
    return RichText(
      text: TextSpan(
        text: text,
        style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF334155)),
        children: const [
          TextSpan(text: ' *', style: TextStyle(color: Color(0xFFE11D48))),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final hasStart = _startDate != null;
    final hasDates = _dateMode == 'dates' ? _selectedDates.isNotEmpty : (hasStart && _endDate != null);
    final hasReason = hasDates && _category.isNotEmpty && (_category != 'lainnya' || _customReasonCtrl.text.trim().length >= 3);
    final duration = _dateMode == 'dates'
        ? _selectedDates.length
        : (hasDates ? _endDate!.difference(_startDate!).inDays + 1 : 0);

    return Scaffold(
      backgroundColor: AzraColors.surface,
      body: SafeArea(
        child: Column(
          children: [
            Container(
              color: AzraColors.surface,
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 10),
              child: Row(
                children: [
                  InkWell(
                    onTap: () => Navigator.pop(context),
                    borderRadius: BorderRadius.circular(12),
                    child: Container(
                      padding: const EdgeInsets.all(9),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(color: const Color(0xFFE2E8F0)),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withValues(alpha: 0.04),
                            blurRadius: 6,
                            offset: const Offset(0, 2),
                          ),
                        ],
                      ),
                      child: const Icon(Icons.arrow_back, size: 18, color: Color(0xFF475569)),
                    ),
                  ),
                  const SizedBox(width: 10),
                  const Expanded(
                    child: Text(
                      'Formulir Pengajuan Cuti',
                      style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF1E293B)),
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                ],
              ),
            ),
            Expanded(
              child: ListView(
                padding: const EdgeInsets.fromLTRB(16, 4, 16, 16),
                children: [
                  AzraCard(
                    padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                    child: Wrap(
                      alignment: WrapAlignment.spaceBetween,
                      crossAxisAlignment: WrapCrossAlignment.center,
                      runSpacing: 8,
                      spacing: 8,
                      children: [
                        Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Text(
                              widget.doctorName ?? 'Dokter RS Azra',
                              style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: Color(0xFF1E293B)),
                            ),
                            Text(
                              widget.doctorSpecialty ?? 'Dokter RS Azra',
                              style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                            ),
                          ],
                        ),
                        Wrap(
                          spacing: 6,
                          runSpacing: 6,
                          children: [
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                              decoration: BoxDecoration(
                                color: AzraColors.mint.withValues(alpha: 0.7),
                                borderRadius: BorderRadius.circular(8),
                                border: Border.all(color: AzraColors.pine.withValues(alpha: 0.2)),
                              ),
                              child: Text(
                                'Cuti Terpakai: ${widget.usedLeaveDays} Hari',
                                style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: AzraColors.pine),
                              ),
                            ),
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                              decoration: BoxDecoration(
                                color: const Color(0xFFF8FAFC),
                                borderRadius: BorderRadius.circular(8),
                                border: Border.all(color: const Color(0xFFE2E8F0)),
                              ),
                              child: Text(
                                'Durasi Cuti: ${duration > 0 ? "$duration Hari" : "-"}',
                                style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: Color(0xFF334155)),
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 14),
                  AzraCard(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        _requiredLabel('Pilih Jenis Tanggal Cuti'),
                        const SizedBox(height: 8),
                        Row(
                          children: [
                            Expanded(
                              child: InkWell(
                                borderRadius: BorderRadius.circular(12),
                                onTap: () => setState(() => _dateMode = 'range'),
                                child: Container(
                                  padding: const EdgeInsets.symmetric(vertical: 10),
                                  decoration: BoxDecoration(
                                    color: _dateMode == 'range' ? AzraColors.pine : const Color(0xFFF8FAFC),
                                    borderRadius: BorderRadius.circular(12),
                                    border: Border.all(
                                      color: _dateMode == 'range' ? AzraColors.pine : const Color(0xFFE2E8F0),
                                    ),
                                  ),
                                  alignment: Alignment.center,
                                  child: Text(
                                    'Rentang Tanggal',
                                    style: TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.w700,
                                      color: _dateMode == 'range' ? Colors.white : const Color(0xFF475569),
                                    ),
                                  ),
                                ),
                              ),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: InkWell(
                                borderRadius: BorderRadius.circular(12),
                                onTap: () => setState(() => _dateMode = 'dates'),
                                child: Container(
                                  padding: const EdgeInsets.symmetric(vertical: 10),
                                  decoration: BoxDecoration(
                                    color: _dateMode == 'dates' ? AzraColors.pine : const Color(0xFFF8FAFC),
                                    borderRadius: BorderRadius.circular(12),
                                    border: Border.all(
                                      color: _dateMode == 'dates' ? AzraColors.pine : const Color(0xFFE2E8F0),
                                    ),
                                  ),
                                  alignment: Alignment.center,
                                  child: Text(
                                    'Pilih Pertanggal',
                                    style: TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.w700,
                                      color: _dateMode == 'dates' ? Colors.white : const Color(0xFF475569),
                                    ),
                                  ),
                                ),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 14),
                        if (_dateMode == 'range') ...[
                          _requiredLabel('1. Tanggal Mulai'),
                          const SizedBox(height: 6),
                          _dateTile(_startDate != null ? AzraFormatters.formatShortDate(_ymd(_startDate!)) : 'dd/mm/yyyy', true, _startDate != null, _pickStartDate),
                          const SizedBox(height: 14),
                          Opacity(
                            opacity: hasStart ? 1 : 0.5,
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                _requiredLabel('2. Tanggal Selesai'),
                                const SizedBox(height: 6),
                                _dateTile(_endDate != null ? AzraFormatters.formatShortDate(_ymd(_endDate!)) : 'dd/mm/yyyy', hasStart, _endDate != null, _pickEndDate),
                              ],
                            ),
                          ),
                        ] else ...[
                          _requiredLabel('1. Pilih Tanggal Cuti (Pertanggal)'),
                          const SizedBox(height: 6),
                          _dateTile(
                            _selectedDates.isEmpty
                                ? 'Ketuk untuk tambah tanggal (mis. 1, 5, 7)'
                                : '${_selectedDates.length} tanggal dipilih (ketuk untuk tambah)',
                            true,
                            _selectedDates.isNotEmpty,
                            _pickIndividualDate,
                          ),
                          if (_selectedDates.isNotEmpty) ...[
                            const SizedBox(height: 10),
                            Wrap(
                              spacing: 6,
                              runSpacing: 6,
                              children: _selectedDates.map((d) {
                                return Chip(
                                  label: Text(
                                    AzraFormatters.formatShortDate(_ymd(d)),
                                    style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: AzraColors.pine),
                                  ),
                                  backgroundColor: AzraColors.mint,
                                  deleteIconColor: const Color(0xFFE11D48),
                                  side: BorderSide(color: AzraColors.pine.withValues(alpha: 0.25)),
                                  onDeleted: () => setState(() => _selectedDates.removeWhere((x) => _ymd(x) == _ymd(d))),
                                );
                              }).toList(),
                            ),
                          ],
                        ],
                        const SizedBox(height: 14),
                        Opacity(
                          opacity: hasDates ? 1 : 0.5,
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              _requiredLabel('3. Kategori Alasan'),
                              const SizedBox(height: 6),
                              DropdownButtonFormField<String>(
                                initialValue: _category.isEmpty ? null : _category,
                                hint: const Text('-', style: TextStyle(color: Color(0xFF94A3B8))),
                                decoration: InputDecoration(
                                  filled: true,
                                  fillColor: hasDates ? const Color(0xFFF8FAFC) : const Color(0xFFE2E8F0),
                                  contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 11),
                                ),
                                items: const [
                                  DropdownMenuItem(value: 'seminar', child: Text('Seminar')),
                                  DropdownMenuItem(value: 'ibadah', child: Text('Ibadah')),
                                  DropdownMenuItem(value: 'liburan', child: Text('Liburan')),
                                  DropdownMenuItem(value: 'keluarga', child: Text('Keluarga')),
                                  DropdownMenuItem(value: 'sakit', child: Text('Sakit')),
                                  DropdownMenuItem(value: 'pendidikan', child: Text('Pendidikan')),
                                  DropdownMenuItem(value: 'lainnya', child: Text('Lainnya')),
                                ],
                                onChanged: hasDates ? (val) => setState(() => _category = val ?? '') : null,
                              ),
                              if (_category == 'lainnya') ...[
                                const SizedBox(height: 10),
                                TextField(
                                  controller: _customReasonCtrl,
                                  onChanged: (_) => setState(() {}),
                                  decoration: const InputDecoration(hintText: 'Tuliskan alasan cuti...'),
                                ),
                              ],
                            ],
                          ),
                        ),
                        const Divider(height: 28, color: Color(0xFFF1F5F9)),
                        Opacity(
                          opacity: hasReason ? 1 : 0.5,
                          child: IgnorePointer(
                            ignoring: !hasReason,
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                RichText(
                                  text: const TextSpan(
                                    text: '4. Dokter Pengganti ',
                                    style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF334155)),
                                    children: [
                                      TextSpan(text: '(Opsional)', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w400, color: Color(0xFF94A3B8))),
                                    ],
                                  ),
                                ),
                                const SizedBox(height: 12),
                                _pickerField(
                                  'Pengganti Dokter Poli',
                                  _poliDoctorName,
                                  hasReason,
                                  () => _pickDoctor('Pengganti Dokter Poli', (d) {
                                    setState(() {
                                      _poliDoctorId = (d?['id'] as num?)?.toInt();
                                      _poliDoctorName = d?['full_name']?.toString();
                                    });
                                  }),
                                ),
                                const SizedBox(height: 12),
                                _pickerField(
                                  'Pengganti Dokter IGD',
                                  _igdDoctorName,
                                  hasReason,
                                  () => _pickDoctor('Pengganti Dokter IGD', (d) {
                                    setState(() {
                                      _igdDoctorId = (d?['id'] as num?)?.toInt();
                                      _igdDoctorName = d?['full_name']?.toString();
                                    });
                                  }),
                                ),
                                const SizedBox(height: 12),
                                _pickerField(
                                  'Pengganti Dokter Visite',
                                  _visiteDoctorName,
                                  hasReason,
                                  () => _pickDoctor('Pengganti Dokter Visite', (d) {
                                    setState(() {
                                      _visiteDoctorId = (d?['id'] as num?)?.toInt();
                                      _visiteDoctorName = d?['full_name']?.toString();
                                    });
                                  }),
                                ),
                              ],
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 4, 16, 16),
              child: SizedBox(
                width: double.infinity,
                child: AzraLoadingButton(
                  label: 'Kirim Pengajuan Cuti',
                  loading: _submitting,
                  icon: Icons.send_outlined,
                  onPressed: hasReason ? _submit : null,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _dateTile(String label, bool enabled, bool hasValue, VoidCallback onTap) {
    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: enabled ? onTap : null,
        borderRadius: BorderRadius.circular(12),
        child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        decoration: BoxDecoration(
          color: enabled ? const Color(0xFFF8FAFC) : const Color(0xFFE2E8F0),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: enabled ? AzraColors.border : const Color(0xFFCBD5E1)),
        ),
        child: Row(
          children: [
            Expanded(
              child: Text(
                label,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  fontSize: 13,
                  color: hasValue ? const Color(0xFF1E293B) : const Color(0xFF94A3B8),
                  fontWeight: hasValue ? FontWeight.w600 : FontWeight.w400,
                ),
              ),
            ),
            const SizedBox(width: 8),
            const Icon(Icons.calendar_today_outlined, size: 16, color: Color(0xFF94A3B8)),
          ],
        ),
      ),
      ),
    );
  }

  Widget _pickerField(String label, String? selectedName, bool enabled, VoidCallback onTap) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(label, style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: Color(0xFF475569))),
        const SizedBox(height: 6),
        InkWell(
          onTap: enabled ? onTap : null,
          borderRadius: BorderRadius.circular(12),
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 11),
            decoration: BoxDecoration(
              color: enabled ? const Color(0xFFF8FAFC) : const Color(0xFFE2E8F0),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: AzraColors.border),
            ),
            child: Row(
              children: [
                const Icon(Icons.search, size: 16, color: Color(0xFF94A3B8)),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    selectedName ?? 'Cari nama / spesialisasi dokter...',
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontSize: 12.5,
                      color: selectedName != null ? const Color(0xFF1E293B) : const Color(0xFF94A3B8),
                      fontWeight: selectedName != null ? FontWeight.w700 : FontWeight.w400,
                    ),
                  ),
                ),
                const Icon(Icons.keyboard_arrow_down, size: 18, color: Color(0xFF94A3B8)),
              ],
            ),
          ),
        ),
      ],
    );
  }
}
