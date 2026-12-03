import 'dart:convert';
import 'dart:io';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import '../../inti/data/app_data_source.dart';
import '../../inti/tema/app_theme.dart';
import '../../inti/widgets/azra_confirm_dialog.dart';

class CreateLeaveScreen extends StatefulWidget {
  const CreateLeaveScreen({super.key});

  @override
  State<CreateLeaveScreen> createState() => _CreateLeaveScreenState();
}

class _CreateLeaveScreenState extends State<CreateLeaveScreen> {
  final AppDataSource _dataSource = AppDataSource();
  final TextEditingController _customReasonController = TextEditingController();

  DateTime? _startDate;
  DateTime? _endDate;
  String? _reasonCategory;
  int? _poliDoctorId;
  int? _igdDoctorId;
  List<int>? _attachmentBytes;
  String? _attachmentName;
  bool _isSubmitting = false;

  static const List<Map<String, String>> _categories = [
    {'value': 'seminar', 'label': 'Seminar'},
    {'value': 'ibadah', 'label': 'Ibadah'},
    {'value': 'liburan', 'label': 'Liburan'},
    {'value': 'keluarga', 'label': 'Keluarga'},
    {'value': 'sakit', 'label': 'Sakit'},
    {'value': 'pendidikan', 'label': 'Pendidikan'},
    {'value': 'lainnya', 'label': 'Lainnya'},
  ];

  DateTime get _minLeaveDate {
    final now = DateTime.now();
    return DateTime(now.year, now.month, now.day).add(const Duration(days: 1));
  }

  int? get _durationDays {
    if (_startDate == null || _endDate == null || _endDate!.isBefore(_startDate!)) return null;
    return _endDate!.difference(_startDate!).inDays + 1;
  }

  bool get _isFormReady {
    final hasDates = _startDate != null && _endDate != null && !_endDate!.isBefore(_startDate!);
    final hasCategory = _reasonCategory != null && _reasonCategory!.isNotEmpty;
    final hasCustom = _reasonCategory != 'lainnya' || _customReasonController.text.trim().isNotEmpty;
    final hasPoli = _poliDoctorId != null;
    final hasIgd = _igdDoctorId != null;
    final hasFile = _attachmentBytes != null && _attachmentName != null;
    return hasDates && hasCategory && hasCustom && hasPoli && hasIgd && hasFile;
  }

  @override
  void dispose() {
    _customReasonController.dispose();
    super.dispose();
  }

  String _formatDate(DateTime? dt) {
    if (dt == null) return 'dd/mm/yyyy';
    return '${dt.day.toString().padLeft(2, '0')}/${dt.month.toString().padLeft(2, '0')}/${dt.year}';
  }

  String _toIsoDate(DateTime dt) {
    return '${dt.year}-${dt.month.toString().padLeft(2, '0')}-${dt.day.toString().padLeft(2, '0')}';
  }

  Future<void> _pickDate({required bool isStart}) async {
    final minDate = isStart ? _minLeaveDate : (_startDate ?? _minLeaveDate);
    final initial = isStart ? (_startDate ?? _minLeaveDate) : (_endDate != null && !_endDate!.isBefore(minDate) ? _endDate! : minDate);

    final picked = await showDatePicker(
      context: context,
      initialDate: initial,
      firstDate: minDate,
      lastDate: DateTime.now().add(const Duration(days: 365)),
      builder: (ctx, child) {
        return Theme(
          data: Theme.of(ctx).copyWith(
            colorScheme: const ColorScheme.light(primary: AppColors.primaryPine),
          ),
          child: child!,
        );
      },
    );

    if (picked == null) return;
    setState(() {
      if (isStart) {
        _startDate = picked;
        if (_endDate != null && _endDate!.isBefore(picked)) {
          _endDate = picked;
        }
      } else {
        _endDate = picked;
      }
    });
  }

  Future<void> _pickAttachment() async {
    final pathController = TextEditingController();
    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (ctx) {
        return Padding(
          padding: EdgeInsets.fromLTRB(20, 20, 20, MediaQuery.of(ctx).viewInsets.bottom + 20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text('Pilih Berkas Bukti / Surat', style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold, color: AppColors.textDark)),
              const SizedBox(height: 12),
              if (!kIsWeb) ...[
                TextField(
                  controller: pathController,
                  decoration: const InputDecoration(
                    labelText: 'Path File Lokal (PDF / JPG / PNG)',
                    hintText: 'Contoh: /sdcard/Download/surat_cuti.pdf',
                  ),
                ),
                const SizedBox(height: 10),
                ElevatedButton(
                  onPressed: () async {
                    final path = pathController.text.trim();
                    if (path.isEmpty) return;
                    final file = File(path);
                    if (!await file.exists()) {
                      if (!ctx.mounted) return;
                      ScaffoldMessenger.of(ctx).showSnackBar(const SnackBar(content: Text('File tidak ditemukan pada path tersebut.')));
                      return;
                    }
                    final bytes = await file.readAsBytes();
                    if (!ctx.mounted) return;
                    setState(() {
                      _attachmentBytes = bytes;
                      _attachmentName = path.split(Platform.pathSeparator).last;
                    });
                    Navigator.pop(ctx);
                  },
                  child: const Text('Gunakan File dari Path'),
                ),
                const SizedBox(height: 8),
              ],
              OutlinedButton.icon(
                onPressed: () {
                  final samplePdf = utf8.encode('%PDF-1.4\n% Surat Keterangan Cuti DokterAzra\n');
                  setState(() {
                    _attachmentBytes = samplePdf;
                    _attachmentName = 'surat_pengajuan_cuti.pdf';
                  });
                  Navigator.pop(ctx);
                },
                icon: const Icon(Icons.description_outlined, size: 18),
                label: const Text('Lampirkan Surat Digital (surat_pengajuan_cuti.pdf)'),
                style: OutlinedButton.styleFrom(
                  foregroundColor: AppColors.primaryPine,
                  side: const BorderSide(color: AppColors.primaryPine),
                  minimumSize: const Size(double.infinity, 44),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
              ),
            ],
          ),
        );
      },
    );
  }

  Future<void> _submit() async {
    if (!_isFormReady || _isSubmitting) return;

    final confirmed = await showAzraConfirmDialog(
      context,
      title: 'Konfirmasi Pengajuan Cuti',
      message: 'Apakah Anda yakin data cuti dan dokter pengganti sudah benar?',
      confirmText: 'Ya, Kirim',
      cancelText: 'Periksa Lagi',
    );
    if (!confirmed) return;

    setState(() => _isSubmitting = true);
    try {
      await _dataSource.api.submitLeaveMultipart(
        startDate: _toIsoDate(_startDate!),
        endDate: _toIsoDate(_endDate!),
        leaveReasonCategory: _reasonCategory!,
        customLeaveReason: _reasonCategory == 'lainnya' ? _customReasonController.text.trim() : null,
        poliReplacementDoctorId: _poliDoctorId!,
        igdVisiteReplacementDoctorId: _igdDoctorId!,
        attachmentBytes: _attachmentBytes!,
        attachmentFilename: _attachmentName!,
      );
      await _dataSource.fetchLeaves();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Pengajuan cuti berhasil dikirim.')),
      );
      Navigator.pop(context, true);
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    } finally {
      if (mounted) setState(() => _isSubmitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final doctors = _dataSource.replacementDoctors;
    final duration = _durationDays;

    return Scaffold(
      backgroundColor: AppColors.lightSurface,
      body: SafeArea(
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 680),
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Row(
                        children: [
                          InkWell(
                            borderRadius: BorderRadius.circular(12),
                            onTap: () => Navigator.pop(context),
                            child: Container(
                              padding: const EdgeInsets.all(8),
                              decoration: BoxDecoration(
                                color: Colors.white,
                                borderRadius: BorderRadius.circular(12),
                                border: Border.all(color: AppColors.cardBorder),
                              ),
                              child: const Icon(Icons.arrow_back_rounded, size: 18, color: AppColors.textDark),
                            ),
                          ),
                          const SizedBox(width: 10),
                          const Text('Formulir Pengajuan Cuti', style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: AppColors.textDark)),
                        ],
                      ),
                      if (duration != null)
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                          decoration: BoxDecoration(color: AppColors.mintAccent, borderRadius: BorderRadius.circular(20)),
                          child: Text('Durasi: $duration Hari', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppColors.primaryPine)),
                        ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  Expanded(
                    child: SingleChildScrollView(
                      child: Container(
                        padding: const EdgeInsets.all(16),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(16),
                          border: Border.all(color: AppColors.cardBorder),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Expanded(
                                  child: _dateBox(
                                    label: 'Tanggal Mulai',
                                    value: _formatDate(_startDate),
                                    onTap: () => _pickDate(isStart: true),
                                  ),
                                ),
                                const SizedBox(width: 10),
                                Expanded(
                                  child: _dateBox(
                                    label: 'Tanggal Selesai',
                                    value: _formatDate(_endDate),
                                    onTap: () => _pickDate(isStart: false),
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 14),
                            _requiredLabel('Kategori Alasan'),
                            const SizedBox(height: 6),
                            DropdownButtonFormField<String?>(
                              value: _reasonCategory,
                              isExpanded: true,
                              decoration: const InputDecoration(),
                              items: [
                                const DropdownMenuItem<String?>(value: null, child: Text('-')),
                                ..._categories.map((c) => DropdownMenuItem<String?>(
                                  value: c['value'],
                                  child: Text(c['label']!),
                                )),
                              ],
                              onChanged: (val) => setState(() => _reasonCategory = val),
                            ),
                            if (_reasonCategory == 'lainnya') ...[
                              const SizedBox(height: 12),
                              _requiredLabel('Alasan Lainnya'),
                              const SizedBox(height: 6),
                              TextField(
                                controller: _customReasonController,
                                onChanged: (_) => setState(() {}),
                                decoration: const InputDecoration(hintText: 'Tuliskan alasan cuti...'),
                              ),
                            ],
                            const SizedBox(height: 14),
                            _requiredLabel('Pengganti Poli'),
                            const SizedBox(height: 6),
                            DropdownButtonFormField<int?>(
                              value: _poliDoctorId,
                              isExpanded: true,
                              decoration: const InputDecoration(),
                              items: [
                                const DropdownMenuItem<int?>(value: null, child: Text('-')),
                                ...doctors.map((d) => DropdownMenuItem<int?>(
                                  value: d.id,
                                  child: Text(d.fullName, overflow: TextOverflow.ellipsis),
                                )),
                              ],
                              onChanged: (val) => setState(() => _poliDoctorId = val),
                            ),
                            const SizedBox(height: 14),
                            _requiredLabel('Pengganti IGD & Visite'),
                            const SizedBox(height: 6),
                            DropdownButtonFormField<int?>(
                              value: _igdDoctorId,
                              isExpanded: true,
                              decoration: const InputDecoration(),
                              items: [
                                const DropdownMenuItem<int?>(value: null, child: Text('-')),
                                ...doctors.map((d) => DropdownMenuItem<int?>(
                                  value: d.id,
                                  child: Text(d.fullName, overflow: TextOverflow.ellipsis),
                                )),
                              ],
                              onChanged: (val) => setState(() => _igdDoctorId = val),
                            ),
                            const SizedBox(height: 14),
                            _requiredLabel('Berkas Bukti / Surat'),
                            const SizedBox(height: 6),
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                              decoration: BoxDecoration(
                                color: AppColors.mintAccent.withValues(alpha: 0.35),
                                borderRadius: BorderRadius.circular(12),
                                border: Border.all(color: AppColors.primaryPine.withValues(alpha: 0.35)),
                              ),
                              child: _attachmentName == null
                                  ? InkWell(
                                      onTap: _pickAttachment,
                                      child: Row(
                                        children: [
                                          Container(
                                            padding: const EdgeInsets.all(8),
                                            decoration: BoxDecoration(color: AppColors.mintAccent, borderRadius: BorderRadius.circular(8)),
                                            child: const Icon(Icons.cloud_upload_outlined, size: 18, color: AppColors.primaryPine),
                                          ),
                                          const SizedBox(width: 10),
                                          const Expanded(
                                            child: Text('Pilih berkas (PDF/JPG/PNG, maks 5 MB)', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: AppColors.textDark)),
                                          ),
                                          const Text('Unggah', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppColors.primaryPine)),
                                        ],
                                      ),
                                    )
                                  : Row(
                                      children: [
                                        const Icon(Icons.description_outlined, size: 18, color: AppColors.primaryPine),
                                        const SizedBox(width: 8),
                                        Expanded(
                                          child: Column(
                                            crossAxisAlignment: CrossAxisAlignment.start,
                                            children: [
                                              Text(_attachmentName!, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppColors.textDark)),
                                              Text('${((_attachmentBytes?.length ?? 0) / (1024 * 1024)).toStringAsFixed(2)} MB', style: const TextStyle(fontSize: 10, color: AppColors.textMuted)),
                                            ],
                                          ),
                                        ),
                                        TextButton(
                                          onPressed: _pickAttachment,
                                          style: TextButton.styleFrom(
                                            backgroundColor: Colors.white,
                                            foregroundColor: AppColors.primaryPine,
                                            minimumSize: const Size(0, 32),
                                            padding: const EdgeInsets.symmetric(horizontal: 10),
                                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8), side: const BorderSide(color: AppColors.cardBorder)),
                                          ),
                                          child: const Text('Ganti', style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold)),
                                        ),
                                        const SizedBox(width: 6),
                                        TextButton(
                                          onPressed: () => setState(() {
                                            _attachmentBytes = null;
                                            _attachmentName = null;
                                          }),
                                          style: TextButton.styleFrom(
                                            backgroundColor: Colors.white,
                                            foregroundColor: AppColors.dangerText,
                                            minimumSize: const Size(0, 32),
                                            padding: const EdgeInsets.symmetric(horizontal: 10),
                                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8), side: BorderSide(color: AppColors.dangerText.withValues(alpha: 0.3))),
                                          ),
                                          child: const Text('Hapus', style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold)),
                                        ),
                                      ],
                                    ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(height: 12),
                  ElevatedButton.icon(
                    onPressed: (_isFormReady && !_isSubmitting) ? _submit : null,
                    icon: _isSubmitting
                        ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                        : const Icon(Icons.send_rounded, size: 18),
                    label: const Text('Kirim Pengajuan Cuti', style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold)),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: _isFormReady ? AppColors.primaryPine : const Color(0xFFCBD5E1),
                      foregroundColor: _isFormReady ? Colors.white : const Color(0xFF64748B),
                      disabledBackgroundColor: const Color(0xFFCBD5E1),
                      disabledForegroundColor: const Color(0xFF64748B),
                      minimumSize: const Size(double.infinity, 48),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _requiredLabel(String text) {
    return RichText(
      text: TextSpan(
        style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppColors.textDark),
        children: [
          TextSpan(text: '$text '),
          const TextSpan(text: '*', style: TextStyle(color: AppColors.dangerText)),
        ],
      ),
    );
  }

  Widget _dateBox({required String label, required String value, required VoidCallback onTap}) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _requiredLabel(label),
        const SizedBox(height: 6),
        InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(12),
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 11),
            decoration: BoxDecoration(
              color: AppColors.inputBg,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: AppColors.cardBorder),
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(value, style: const TextStyle(fontSize: 13, color: AppColors.textDark)),
                const Icon(Icons.calendar_today_outlined, size: 16, color: AppColors.textMuted),
              ],
            ),
          ),
        ),
      ],
    );
  }
}
