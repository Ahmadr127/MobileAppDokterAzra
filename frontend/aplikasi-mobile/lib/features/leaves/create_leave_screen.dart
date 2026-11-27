import 'package:flutter/material.dart';
import '../../core/theme/app_theme.dart';
import '../../core/data/app_data_source.dart';
import '../../core/models/models.dart';

class CreateLeaveScreen extends StatefulWidget {
  const CreateLeaveScreen({super.key});

  @override
  State<CreateLeaveScreen> createState() => _CreateLeaveScreenState();
}

class _CreateLeaveScreenState extends State<CreateLeaveScreen> {
  final AppDataSource _dataSource = AppDataSource();

  DateTime _startDate = DateTime.now().add(const Duration(days: 3));
  DateTime _endDate = DateTime.now().add(const Duration(days: 5));
  String _selectedCategory = 'Seminar';
  final TextEditingController _customReasonController = TextEditingController();

  String _poliDoctor = 'dr. Budi Santoso, Sp.PD';
  String _igdDoctor = 'dr. Citra Dewi, Sp.PD';
  bool _hasUploadedFile = false;

  final List<String> _categories = [
    'Ibadah',
    'Liburan',
    'Seminar',
    'Pendidikan',
    'Keluarga',
    'Sakit',
    'Lainnya',
  ];

  int get _calculatedDays => _endDate.difference(_startDate).inDays + 1;

  void _submit() {
    if (_selectedCategory == 'Lainnya' && _customReasonController.text.trim().length < 3) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Detail alasan wajib diisi minimal 3 karakter untuk kategori Lainnya.')),
      );
      return;
    }

    final newLeave = LeaveRequestModel(
      id: DateTime.now().millisecondsSinceEpoch,
      doctorId: _dataSource.currentDoctor.id,
      leaveReasonCategory: _selectedCategory.toLowerCase(),
      customLeaveReason: _selectedCategory == 'Lainnya' ? _customReasonController.text.trim() : 'Kegiatan $_selectedCategory',
      startDate: '${_startDate.day} ${_monthName(_startDate.month)} ${_startDate.year}',
      endDate: '${_endDate.day} ${_monthName(_endDate.month)} ${_endDate.year}',
      durationDays: _calculatedDays,
      poliReplacementDoctorName: _poliDoctor,
      igdVisiteReplacementDoctorName: _igdDoctor,
      status: 'pending',
      approvalStage: 'level_1_review',
      reviewerNote: 'Menunggu review administratif SDM RS Azra',
      submittedAt: 'Hari ini',
    );

    _dataSource.addLeaveRequest(newLeave);

    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: const Text('Pengajuan cuti berhasil dikirim ke SDM (Level 1)!'),
        backgroundColor: AppColors.primaryPine,
      ),
    );

    Navigator.pop(context);
  }

  String _monthName(int m) {
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return months[m - 1];
  }

  @override
  Widget build(BuildContext context) {
    final doc = _dataSource.currentDoctor;

    return Scaffold(
      backgroundColor: AppColors.lightSurface,
      appBar: AppBar(
        title: const Text('Formulir Cuti'),
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Doctor Card
            Card(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Row(
                  children: [
                    CircleAvatar(
                      backgroundColor: AppColors.mintAccent,
                      child: Text(
                        doc.fullName.substring(4, 5),
                        style: const TextStyle(color: AppColors.primaryPine, fontWeight: FontWeight.bold),
                      ),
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
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                      decoration: BoxDecoration(
                        color: AppColors.mintAccent,
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: Text(
                        'Sisa: ${doc.annualLeaveQuota} Hari',
                        style: const TextStyle(color: AppColors.primaryPine, fontSize: 12, fontWeight: FontWeight.bold),
                      ),
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 20),

            // Date Range Picker
            const Text(
              'RENTANG TANGGAL CUTI',
              style: TextStyle(fontSize: 11, letterSpacing: 0.8, fontWeight: FontWeight.bold, color: AppColors.textMuted),
            ),
            const SizedBox(height: 8),
            Row(
              children: [
                Expanded(
                  child: InkWell(
                    onTap: () async {
                      final picked = await showDatePicker(
                        context: context,
                        initialDate: _startDate,
                        firstDate: DateTime.now(),
                        lastDate: DateTime.now().add(const Duration(days: 180)),
                      );
                      if (picked != null) {
                        setState(() {
                          _startDate = picked;
                          if (_endDate.isBefore(_startDate)) _endDate = _startDate;
                        });
                      }
                    },
                    child: Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(color: AppColors.cardBorder),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text('Tanggal Mulai', style: TextStyle(fontSize: 11, color: AppColors.textMuted)),
                          const SizedBox(height: 4),
                          Text('${_startDate.day} ${_monthName(_startDate.month)} ${_startDate.year}',
                              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
                        ],
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: InkWell(
                    onTap: () async {
                      final picked = await showDatePicker(
                        context: context,
                        initialDate: _endDate,
                        firstDate: _startDate,
                        lastDate: DateTime.now().add(const Duration(days: 180)),
                      );
                      if (picked != null) setState(() => _endDate = picked);
                    },
                    child: Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(color: AppColors.cardBorder),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text('Tanggal Selesai', style: TextStyle(fontSize: 11, color: AppColors.textMuted)),
                          const SizedBox(height: 4),
                          Text('${_endDate.day} ${_monthName(_endDate.month)} ${_endDate.year}',
                              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
                        ],
                      ),
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 8),
            Text('Total Durasi: $_calculatedDays Hari Kerja', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: AppColors.primaryPine)),
            const SizedBox(height: 20),

            // Alasan Cuti
            const Text(
              'ALASAN CUTI',
              style: TextStyle(fontSize: 11, letterSpacing: 0.8, fontWeight: FontWeight.bold, color: AppColors.textMuted),
            ),
            const SizedBox(height: 8),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: _categories.map((cat) {
                final isSelected = _selectedCategory == cat;
                return ChoiceChip(
                  label: Text(cat),
                  selected: isSelected,
                  selectedColor: AppColors.primaryPine,
                  labelStyle: TextStyle(
                    color: isSelected ? Colors.white : AppColors.textDark,
                    fontWeight: isSelected ? FontWeight.bold : FontWeight.normal,
                    fontSize: 12,
                  ),
                  onSelected: (val) => setState(() => _selectedCategory = cat),
                );
              }).toList(),
            ),
            if (_selectedCategory == 'Lainnya') ...[
              const SizedBox(height: 12),
              TextField(
                controller: _customReasonController,
                decoration: const InputDecoration(
                  hintText: 'Tuliskan detail alasan cuti lainnya (wajib)...',
                ),
              ),
            ],
            const SizedBox(height: 24),

            // DOKTER PENGGANTI (CROSS-COVERING)
            const Text(
              'DOKTER YANG MENGGANTIKAN (WAJIB)',
              style: TextStyle(fontSize: 11, letterSpacing: 0.8, fontWeight: FontWeight.bold, color: AppColors.textMuted),
            ),
            const SizedBox(height: 8),
            const Text('1. Pengganti Praktik Poli:', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600)),
            const SizedBox(height: 4),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 14),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: AppColors.cardBorder),
              ),
              child: DropdownButtonHideUnderline(
                child: DropdownButton<String>(
                  value: _poliDoctor,
                  isExpanded: true,
                  items: ['dr. Budi Santoso, Sp.PD', 'dr. Citra Dewi, Sp.PD', 'dr. Riko Kusuma, Sp.A']
                      .map((d) => DropdownMenuItem(value: d, child: Text(d, style: const TextStyle(fontSize: 13))))
                      .toList(),
                  onChanged: (val) => setState(() => _poliDoctor = val!),
                ),
              ),
            ),
            const SizedBox(height: 12),
            const Text('2. Pengganti Konsul IGD & Visite:', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600)),
            const SizedBox(height: 4),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 14),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: AppColors.cardBorder),
              ),
              child: DropdownButtonHideUnderline(
                child: DropdownButton<String>(
                  value: _igdDoctor,
                  isExpanded: true,
                  items: ['dr. Citra Dewi, Sp.PD', 'dr. Budi Santoso, Sp.PD', 'dr. Riko Kusuma, Sp.A']
                      .map((d) => DropdownMenuItem(value: d, child: Text(d, style: const TextStyle(fontSize: 13))))
                      .toList(),
                  onChanged: (val) => setState(() => _igdDoctor = val!),
                ),
              ),
            ),
            const SizedBox(height: 24),

            // LAMPIRAN BERKAS BUKTI
            const Text(
              'FOTO BUKTI / LAMPIRAN RESMI',
              style: TextStyle(fontSize: 11, letterSpacing: 0.8, fontWeight: FontWeight.bold, color: AppColors.textMuted),
            ),
            const SizedBox(height: 8),
            InkWell(
              onTap: () {
                setState(() => _hasUploadedFile = !_hasUploadedFile);
              },
              child: Container(
                width: double.infinity,
                padding: const EdgeInsets.all(20),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: AppColors.cardBorder, style: BorderStyle.solid),
                ),
                child: Column(
                  children: [
                    Icon(
                      _hasUploadedFile ? Icons.check_circle : Icons.cloud_upload_outlined,
                      size: 36,
                      color: _hasUploadedFile ? AppColors.successText : AppColors.primaryPine,
                    ),
                    const SizedBox(height: 8),
                    Text(
                      _hasUploadedFile ? 'Surat_Tugas_Seminar.pdf (1.2 MB)' : 'Klik untuk Unggah Berkas Bukti',
                      style: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                        color: _hasUploadedFile ? AppColors.successText : AppColors.textDark,
                      ),
                    ),
                    const SizedBox(height: 2),
                    const Text('Format PDF, JPG, PNG (Maks 5 MB)', style: TextStyle(fontSize: 11, color: AppColors.textMuted)),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 32),

            // Submit Button
            ElevatedButton(
              onPressed: _submit,
              child: const Text('Kirim Pengajuan Cuti'),
            ),
            const SizedBox(height: 20),
          ],
        ),
      ),
    );
  }
}
