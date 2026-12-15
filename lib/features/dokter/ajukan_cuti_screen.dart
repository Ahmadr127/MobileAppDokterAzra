import 'package:flutter/material.dart';
import '../../core/network/api_client.dart';
import '../../core/theme/azra_theme.dart';
import '../../core/widgets/azra_widgets.dart';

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
  DateTime? _startDate;
  DateTime? _endDate;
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
      return s.compareTo(map['start'].toString()) >= 0 && s.compareTo(map['end'].toString()) <= 0;
    });
  }

  bool _rangeOverlaps(DateTime start, DateTime end) {
    final s = _ymd(start);
    final e = _ymd(end);
    return widget.blockedRanges.any((r) {
      final map = r as Map<String, dynamic>;
      return map['start'].toString().compareTo(e) <= 0 && map['end'].toString().compareTo(s) >= 0;
    });
  }

  Future<void> _pickStartDate() async {
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final picked = await showDatePicker(
      context: context,
      initialDate: _startDate ?? today,
      firstDate: today,
      lastDate: DateTime(today.year + 2),
      selectableDayPredicate: (day) => !_isBlocked(day),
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
    final picked = await showDatePicker(
      context: context,
      initialDate: _endDate ?? _startDate!,
      firstDate: _startDate!,
      lastDate: DateTime(_startDate!.year + 2),
      selectableDayPredicate: (day) => !_rangeOverlaps(_startDate!, day),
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
    if (_startDate == null || _endDate == null || _category.isEmpty || _submitting) return;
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
        'start_date': _ymd(_startDate!),
        'end_date': _ymd(_endDate!),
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

  @override
  Widget build(BuildContext context) {
    final hasStart = _startDate != null;
    final hasDates = hasStart && _endDate != null;
    final hasReason = hasDates && _category.isNotEmpty && (_category != 'lainnya' || _customReasonCtrl.text.trim().length >= 3);
    final duration = hasDates ? _endDate!.difference(_startDate!).inDays + 1 : 0;

    return Scaffold(
      appBar: AppBar(title: const Text('Formulir Pengajuan Cuti', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800))),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          AzraCard(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (widget.doctorName != null && widget.doctorName!.isNotEmpty) ...[
                  Text(widget.doctorName!, style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: Color(0xFF1E293B))),
                  Text(widget.doctorSpecialty ?? 'Dokter RS Azra', style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                  const SizedBox(height: 8),
                ],
                Wrap(
                  spacing: 8,
                  runSpacing: 6,
                  children: [
                    AzraBadge(
                      text: 'Cuti Terpakai: ${widget.usedLeaveDays} Hari',
                      background: AzraColors.mint,
                      foreground: AzraColors.pine,
                    ),
                    AzraBadge(
                      text: 'Durasi Cuti: ${duration > 0 ? "$duration Hari" : "-"}',
                      background: const Color(0xFFF1F5F9),
                      foreground: const Color(0xFF1E293B),
                    ),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          AzraCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text('1. Tanggal Mulai *', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                          const SizedBox(height: 6),
                          _dateTile(_startDate != null ? _ymd(_startDate!) : 'dd/mm/yyyy', true, _pickStartDate),
                        ],
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Opacity(
                        opacity: hasStart ? 1 : 0.45,
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text('2. Tanggal Selesai *', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                            const SizedBox(height: 6),
                            _dateTile(_endDate != null ? _ymd(_endDate!) : 'dd/mm/yyyy', hasStart, _pickEndDate),
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 14),
                Opacity(
                  opacity: hasDates ? 1 : 0.45,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text('3. Kategori Alasan *', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                      const SizedBox(height: 6),
                      DropdownButtonFormField<String>(
                        initialValue: _category.isEmpty ? null : _category,
                        hint: const Text('-'),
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
                const SizedBox(height: 14),
                Opacity(
                  opacity: hasReason ? 1 : 0.45,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text('4. Dokter Pengganti Satu KSM (Opsional)', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                      const SizedBox(height: 8),
                      _pickerTile(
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
                      const SizedBox(height: 8),
                      _pickerTile(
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
                      const SizedBox(height: 8),
                      _pickerTile(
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
              ],
            ),
          ),
          const SizedBox(height: 16),
          AzraLoadingButton(
            label: 'Kirim Pengajuan Cuti',
            loading: _submitting,
            icon: Icons.send,
            onPressed: hasReason ? _submit : null,
          ),
        ],
      ),
    );
  }

  Widget _dateTile(String label, bool enabled, VoidCallback onTap) {
    return InkWell(
      onTap: enabled ? onTap : null,
      borderRadius: BorderRadius.circular(12),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        decoration: BoxDecoration(
          color: enabled ? const Color(0xFFF8FAFC) : const Color(0xFFE2E8F0),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: AzraColors.border),
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text(label, style: const TextStyle(fontSize: 13)),
            const Icon(Icons.calendar_today, size: 16, color: Color(0xFF64748B)),
          ],
        ),
      ),
    );
  }

  Widget _pickerTile(String label, String? selectedName, bool enabled, VoidCallback onTap) {
    return InkWell(
      onTap: enabled ? onTap : null,
      borderRadius: BorderRadius.circular(12),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 11),
        decoration: BoxDecoration(
          color: enabled ? const Color(0xFFF8FAFC) : const Color(0xFFE2E8F0),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: AzraColors.border),
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Expanded(
              child: Text(
                selectedName ?? '$label: -',
                overflow: TextOverflow.ellipsis,
                style: TextStyle(fontSize: 12, fontWeight: selectedName != null ? FontWeight.w700 : FontWeight.w500),
              ),
            ),
            const Icon(Icons.search, size: 16, color: Color(0xFF64748B)),
          ],
        ),
      ),
    );
  }
}
