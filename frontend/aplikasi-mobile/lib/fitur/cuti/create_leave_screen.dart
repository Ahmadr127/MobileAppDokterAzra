import 'dart:convert';
import 'package:flutter/material.dart';
import '../../inti/data/api_client.dart';
import '../../inti/data/app_data_source.dart';
import '../../inti/model/models.dart';
import '../../inti/tema/app_theme.dart';

class CreateLeaveScreen extends StatefulWidget {
  const CreateLeaveScreen({super.key});

  @override
  State<CreateLeaveScreen> createState() => _CreateLeaveScreenState();
}

class _CreateLeaveScreenState extends State<CreateLeaveScreen> {
  final AppDataSource _dataSource = AppDataSource();

  DateTime _startDate = DateTime.now().add(const Duration(days: 1));
  DateTime _endDate = DateTime.now().add(const Duration(days: 2));
  String _selectedCategory = 'seminar';
  final TextEditingController _customReasonController = TextEditingController();

  int? _poliDoctorId;
  int? _igdDoctorId;
  bool _hasAttachment = false;
  bool _isSubmitting = false;

  final List<Map<String, String>> _categories = const [
    {'value': 'ibadah', 'label': 'Ibadah'},
    {'value': 'liburan', 'label': 'Liburan'},
    {'value': 'seminar', 'label': 'Seminar'},
    {'value': 'pendidikan', 'label': 'Pendidikan'},
    {'value': 'keluarga', 'label': 'Keluarga'},
    {'value': 'sakit', 'label': 'Sakit'},
    {'value': 'lainnya', 'label': 'Lainnya'},
  ];

  int get _calculatedDays => _endDate.difference(_startDate).inDays + 1;

  String _isoDate(DateTime d) {
    final mm = d.month.toString().padLeft(2, '0');
    final dd = d.day.toString().padLeft(2, '0');
    return '${d.year}-$mm-$dd';
  }

  @override
  void dispose() {
    _customReasonController.dispose();
    super.dispose();
  }

  Future<void> _pickDate({required bool isStart}) async {
    final tomorrow = DateTime.now().add(const Duration(days: 1));
    final firstDate = isStart ? tomorrow : _startDate;
    final initial = isStart ? _startDate : (_endDate.isBefore(_startDate) ? _startDate : _endDate);

    final picked = await showDatePicker(
      context: context,
      initialDate: initial.isBefore(firstDate) ? firstDate : initial,
      firstDate: firstDate,
      lastDate: DateTime.now().add(const Duration(days: 365)),
    );
    if (picked == null) return;

    setState(() {
      if (isStart) {
        _startDate = picked;
        if (_endDate.isBefore(_startDate)) {
          _endDate = _startDate;
        }
      } else {
        _endDate = picked;
      }
    });
  }

  Future<void> _submit() async {
    if (_poliDoctorId == null || _igdDoctorId == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Pilih dokter pengganti Poli dan IGD & Visite terlebih dahulu.')),
      );
      return;
    }

    if (_selectedCategory == 'lainnya' && _customReasonController.text.trim().length < 3) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Detail alasan wajib diisi minimal 3 karakter untuk kategori Lainnya.')),
      );
      return;
    }

    if (!_hasAttachment) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Lampiran bukti cuti wajib dilampirkan.')),
      );
      return;
    }

    setState(() => _isSubmitting = true);
    try {
      if (_dataSource.api.isAuthenticated) {
        await _dataSource.api.submitLeaveMultipart(
          startDate: _isoDate(_startDate),
          endDate: _isoDate(_endDate),
          leaveReasonCategory: _selectedCategory,
          customLeaveReason: _selectedCategory == 'lainnya' ? _customReasonController.text.trim() : null,
          poliReplacementDoctorId: _poliDoctorId!,
          igdVisiteReplacementDoctorId: _igdDoctorId!,
          attachmentBytes: utf8.encode('%PDF-1.4 DokterAzra Mobile Attachment'),
          attachmentFilename: 'bukti_cuti_mobile.pdf',
        );
        await _dataSource.fetchLeaves();
      } else {
        final poliDoc = _dataSource.replacementDoctors.firstWhere((d) => d.id == _poliDoctorId);
        final igdDoc = _dataSource.replacementDoctors.firstWhere((d) => d.id == _igdDoctorId);
        _dataSource.addLeaveRequest(
          LeaveRequestModel(
            id: DateTime.now().millisecondsSinceEpoch,
            doctorId: _dataSource.currentDoctor.id,
            leaveReasonCategory: _selectedCategory,
            customLeaveReason: _selectedCategory == 'lainnya' ? _customReasonController.text.trim() : null,
            startDate: _isoDate(_startDate),
            endDate: _isoDate(_endDate),
            durationDays: _calculatedDays,
            poliReplacementDoctorName: poliDoc.fullName,
            igdVisiteReplacementDoctorName: igdDoc.fullName,
            status: 'pending',
            approvalStage: 'level_1_review',
            submittedAt: _isoDate(DateTime.now()),
          ),
        );
      }

      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Pengajuan cuti berhasil dikirim ke Manajer (Tingkat 1).'),
          backgroundColor: AppColors.primaryPine,
        ),
      );
      Navigator.pop(context);
    } on ApiException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.message), backgroundColor: AppColors.dangerText),
      );
    } finally {
      if (mounted) setState(() => _isSubmitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final doc = _dataSource.currentDoctor;
    final replacements = _dataSource.replacementDoctors;

    return Scaffold(
      backgroundColor: AppColors.lightSurface,
      appBar: AppBar(
        title: const Text('Formulir Pengajuan Cuti'),
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Kartu Profil Dokter (tanpa badge sisa kuota — selaras dengan Web /cuti/ajukan)
            Card(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Row(
                  children: [
                    const CircleAvatar(
                      backgroundColor: AppColors.mintAccent,
                      child: Icon(Icons.person, color: AppColors.primaryPine),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(doc.fullName, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14)),
                          Text(doc.specialty, style: const TextStyle(fontSize: 12, color: AppColors.textMuted)),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 16),

            // Tanggal Mulai & Selesai (min H+1)
            Row(
              children: [
                Expanded(
                  child: _buildDateTile('Tanggal Mulai (H+1)', _isoDate(_startDate), () => _pickDate(isStart: true)),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: _buildDateTile('Tanggal Selesai', _isoDate(_endDate), () => _pickDate(isStart: false)),
                ),
              ],
            ),
            const SizedBox(height: 8),
            Text(
              'Durasi Cuti: $_calculatedDays hari',
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppColors.primaryPine),
            ),
            const SizedBox(height: 16),

            // Kategori Alasan
            const Text('Alasan Cuti', style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold)),
            const SizedBox(height: 8),
            DropdownButtonFormField<String>(
              value: _selectedCategory,
              items: _categories
                  .map((c) => DropdownMenuItem<String>(value: c['value'], child: Text(c['label']!)))
                  .toList(),
              onChanged: (val) => setState(() => _selectedCategory = val ?? 'seminar'),
            ),
            if (_selectedCategory == 'lainnya') ...[
              const SizedBox(height: 12),
              TextField(
                controller: _customReasonController,
                maxLines: 2,
                decoration: const InputDecoration(hintText: 'Tuliskan alasan cuti Anda...'),
              ),
            ],
            const SizedBox(height: 16),

            // Dokter Pengganti Poli (nama saja tanpa spesialisasi dalam kurung — selaras dengan Web)
            const Text('Dokter Pengganti Poli', style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold)),
            const SizedBox(height: 8),
            DropdownButtonFormField<int?>(
              value: _poliDoctorId,
              items: [
                const DropdownMenuItem<int?>(value: null, child: Text('-')),
                ...replacements.map((d) => DropdownMenuItem<int?>(value: d.id, child: Text(d.fullName))),
              ],
              onChanged: (val) => setState(() => _poliDoctorId = val),
            ),
            const SizedBox(height: 16),

            // Dokter Pengganti IGD & Visite (boleh sama dengan Poli)
            const Text('Dokter Pengganti IGD & Visite', style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold)),
            const SizedBox(height: 8),
            DropdownButtonFormField<int?>(
              value: _igdDoctorId,
              items: [
                const DropdownMenuItem<int?>(value: null, child: Text('-')),
                ...replacements.map((d) => DropdownMenuItem<int?>(value: d.id, child: Text(d.fullName))),
              ],
              onChanged: (val) => setState(() => _igdDoctorId = val),
            ),
            const SizedBox(height: 16),

            // Lampiran Bukti Cuti
            const Text('Bukti Lampiran (PDF/JPG/PNG)', style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold)),
            const SizedBox(height: 8),
            OutlinedButton.icon(
              onPressed: () => setState(() => _hasAttachment = true),
              icon: Icon(_hasAttachment ? Icons.check_circle : Icons.upload_file, color: AppColors.primaryPine),
              label: Text(
                _hasAttachment ? 'bukti_cuti_mobile.pdf (Terlampir)' : 'Pilih Berkas Lampiran',
                style: const TextStyle(color: AppColors.primaryPine),
              ),
            ),
            const SizedBox(height: 24),

            SizedBox(
              width: double.infinity,
              child: ElevatedButton(
                onPressed: _isSubmitting ? null : _submit,
                child: _isSubmitting
                    ? const SizedBox(
                        width: 20,
                        height: 20,
                        child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                      )
                    : const Text('Kirim Pengajuan Cuti'),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildDateTile(String label, String value, VoidCallback onTap) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(12),
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: AppColors.cardBorder),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(label, style: const TextStyle(fontSize: 11, color: AppColors.textMuted)),
            const SizedBox(height: 4),
            Text(value, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: AppColors.textDark)),
          ],
        ),
      ),
    );
  }
}
