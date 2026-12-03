import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../inti/data/app_data_source.dart';
import '../../inti/tema/app_theme.dart';
import '../../inti/widgets/azra_confirm_dialog.dart';
import 'dashboard_summary_bar.dart';

class DashboardJasmedTab extends StatefulWidget {
  const DashboardJasmedTab({super.key});

  @override
  State<DashboardJasmedTab> createState() => _DashboardJasmedTabState();
}

class _DashboardJasmedTabState extends State<DashboardJasmedTab> {
  final AppDataSource _dataSource = AppDataSource();
  bool _loading = true;
  String _statusFilter = '';
  List<Map<String, dynamic>> _items = [];
  List<Map<String, dynamic>> _doctors = [];
  Map<String, dynamic> _stats = {};

  @override
  void initState() {
    super.initState();
    _load();
  }

  String _rp(num val) {
    return NumberFormat.currency(locale: 'id_ID', symbol: 'Rp ', decimalDigits: 0).format(val);
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final q = _statusFilter.isNotEmpty ? '?status=$_statusFilter' : '';
      final res = await _dataSource.api.getJson('/dashboard/jasmed$q');
      setState(() {
        _items = List<Map<String, dynamic>>.from(res['data'] ?? []);
        _doctors = List<Map<String, dynamic>>.from(res['doctors'] ?? []);
        _stats = Map<String, dynamic>.from(res['stats'] ?? {});
      });
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _openFormModal([Map<String, dynamic>? item]) async {
    final isEdit = item != null;
    int? doctorId = item?['doctor_id'] as int? ?? (_doctors.isNotEmpty ? _doctors.first['id'] as int : null);
    final serviceCtrl = TextEditingController(text: item?['service_type']?.toString() ?? '');
    final patientCtrl = TextEditingController(text: item?['patient_label']?.toString() ?? '');
    final amountCtrl = TextEditingController(text: item?['amount'] != null ? (item!['amount'] as num).toInt().toString() : '');
    final dateCtrl = TextEditingController(text: item?['service_date']?.toString() ?? DateTime.now().toIso8601String().substring(0, 10));
    String status = item?['status']?.toString() ?? 'pending';

    final saved = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) => AlertDialog(
          title: Text(isEdit ? 'Ubah Tagihan Jasmed' : 'Tambah Tagihan Jasmed', style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold)),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                if (_doctors.isNotEmpty)
                  DropdownButtonFormField<int>(
                    value: doctorId,
                    isExpanded: true,
                    decoration: const InputDecoration(labelText: 'Dokter'),
                    items: _doctors.map((d) => DropdownMenuItem<int>(value: d['id'] as int, child: Text(d['full_name'].toString()))).toList(),
                    onChanged: (v) => setDialogState(() => doctorId = v),
                  ),
                const SizedBox(height: 10),
                TextField(controller: serviceCtrl, decoration: const InputDecoration(labelText: 'Tindakan / Layanan Medis')),
                const SizedBox(height: 10),
                TextField(controller: patientCtrl, decoration: const InputDecoration(labelText: 'Nama / Label Pasien')),
                const SizedBox(height: 10),
                TextField(controller: amountCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Nominal (Rp)')),
                const SizedBox(height: 10),
                TextField(controller: dateCtrl, decoration: const InputDecoration(labelText: 'Tanggal (YYYY-MM-DD)')),
                if (isEdit) ...[
                  const SizedBox(height: 10),
                  DropdownButtonFormField<String>(
                    value: status,
                    decoration: const InputDecoration(labelText: 'Status Klaim'),
                    items: const [
                      DropdownMenuItem(value: 'pending', child: Text('Menunggu')),
                      DropdownMenuItem(value: 'terverifikasi', child: Text('Terverifikasi')),
                      DropdownMenuItem(value: 'cair', child: Text('Cair')),
                    ],
                    onChanged: (v) => setDialogState(() => status = v ?? 'pending'),
                  ),
                ],
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Batal')),
            ElevatedButton(
              onPressed: () => Navigator.pop(ctx, true),
              style: ElevatedButton.styleFrom(minimumSize: const Size(0, 38)),
              child: const Text('Simpan'),
            ),
          ],
        ),
      ),
    );
    if (saved != true) return;

    try {
      final payload = {
        'doctor_id': doctorId,
        'service_type': serviceCtrl.text.trim(),
        'patient_label': patientCtrl.text.trim(),
        'amount': num.tryParse(amountCtrl.text.trim()) ?? 0,
        'service_date': dateCtrl.text.trim(),
        if (isEdit) 'status': status,
      };
      if (isEdit) {
        await _dataSource.api.patchJson('/dashboard/jasmed/${item['id']}', payload);
      } else {
        await _dataSource.api.postJson('/dashboard/jasmed', payload);
      }
      await _load();
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  Future<void> _action(String path, String title, String msg, {bool isDanger = false, String method = 'PATCH'}) async {
    final ok = await showAzraConfirmDialog(context, title: title, message: msg, isDanger: isDanger);
    if (!ok) return;
    try {
      if (method == 'DELETE') {
        await _dataSource.api.deleteJson(path);
      } else {
        await _dataSource.api.patchJson(path);
      }
      await _load();
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  @override
  Widget build(BuildContext context) {
    final isTablet = MediaQuery.of(context).size.width >= 768;
    final summaryItems = [
      SummaryStatItem(label: 'Menunggu Audit', shortLabel: 'Menunggu', value: _rp((_stats['pending'] ?? 0) as num), color: AppColors.pendingText, badgeBg: AppColors.pendingBg),
      SummaryStatItem(label: 'Telah Terverifikasi', shortLabel: 'Verif', value: _rp((_stats['verified'] ?? 0) as num), color: AppColors.blueText, badgeBg: AppColors.blueBg),
      SummaryStatItem(label: 'Total Dicairkan', shortLabel: 'Cair', value: _rp((_stats['disbursed'] ?? 0) as num), color: AppColors.successText, badgeBg: AppColors.successBg),
    ];

    return Column(
      children: [
        DashboardSummaryBar(title: 'Ringkasan Jasmed', items: summaryItems),
        Container(
          color: Colors.white,
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
          child: Row(
            children: [
              Expanded(
                child: SizedBox(
                  height: 34,
                  child: ListView(
                    scrollDirection: Axis.horizontal,
                    children: [
                      _chip('', 'Semua'),
                      const SizedBox(width: 6),
                      _chip('pending', 'Menunggu'),
                      const SizedBox(width: 6),
                      _chip('terverifikasi', 'Terverifikasi'),
                      const SizedBox(width: 6),
                      _chip('cair', 'Cair'),
                    ],
                  ),
                ),
              ),
              if (_dataSource.canCreateJasmed) ...[
                const SizedBox(width: 8),
                ElevatedButton.icon(
                  onPressed: () => _openFormModal(),
                  icon: const Icon(Icons.add_rounded, size: 16),
                  label: const Text('Tambah', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
                  style: ElevatedButton.styleFrom(minimumSize: const Size(0, 36), padding: const EdgeInsets.symmetric(horizontal: 12)),
                ),
              ],
            ],
          ),
        ),
        const Divider(height: 1, color: AppColors.cardBorder),
        Expanded(
          child: _loading
              ? const Center(child: CircularProgressIndicator(color: AppColors.primaryPine))
              : RefreshIndicator(
                  color: AppColors.primaryPine,
                  onRefresh: _load,
                  child: _items.isEmpty
                      ? ListView(padding: const EdgeInsets.all(24), children: const [Center(child: Text('Belum ada rincian jasa medis.', style: TextStyle(color: AppColors.textMuted)))])
                      : isTablet
                          ? GridView.builder(
                              padding: const EdgeInsets.all(16),
                              gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(crossAxisCount: 2, crossAxisSpacing: 14, mainAxisSpacing: 14, mainAxisExtent: 210),
                              itemCount: _items.length,
                              itemBuilder: (_, i) => _card(_items[i]),
                            )
                          : ListView.separated(
                              padding: const EdgeInsets.all(16),
                              itemCount: _items.length,
                              separatorBuilder: (_, __) => const SizedBox(height: 12),
                              itemBuilder: (_, i) => _card(_items[i]),
                            ),
                ),
        ),
      ],
    );
  }

  Widget _chip(String status, String label) {
    final active = _statusFilter == status;
    return ChoiceChip(
      label: Text(label),
      selected: active,
      showCheckmark: false,
      onSelected: (_) {
        setState(() => _statusFilter = status);
        _load();
      },
      selectedColor: AppColors.darkPine,
      backgroundColor: Colors.white,
      side: BorderSide(color: active ? AppColors.darkPine : AppColors.cardBorder),
      labelStyle: TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: active ? Colors.white : AppColors.textMuted),
    );
  }

  Widget _card(Map<String, dynamic> item) {
    final status = (item['status'] ?? 'pending').toString();
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(16), border: Border.all(color: AppColors.cardBorder)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Expanded(child: Text(item['service_type'].toString(), maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: AppColors.textDark))),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(
                      color: status == 'cair' ? AppColors.successBg : (status == 'terverifikasi' ? AppColors.blueBg : AppColors.pendingBg),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Text(status == 'pending' ? 'MENUNGGU' : status.toUpperCase(), style: TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: status == 'cair' ? AppColors.successText : (status == 'terverifikasi' ? AppColors.blueText : AppColors.pendingText))),
                  ),
                ],
              ),
              const SizedBox(height: 2),
              Text(item['doctor_name'].toString(), style: const TextStyle(fontSize: 12, color: AppColors.textMuted)),
              const SizedBox(height: 8),
              Container(
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(color: const Color(0xFFF8FAFC), borderRadius: BorderRadius.circular(10), border: Border.all(color: AppColors.cardBorder)),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Expanded(child: Text('${item['patient_label']} • ${item['service_date']}', maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 11, color: AppColors.textMuted))),
                    Text(_rp((item['amount'] ?? 0) as num), style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: AppColors.primaryPine)),
                  ],
                ),
              ),
            ],
          ),
          if (_dataSource.canVerifyJasmed || _dataSource.canDisburseJasmed || _dataSource.canEditJasmed || _dataSource.canDeleteJasmed) ...[
            const SizedBox(height: 8),
            Column(
              children: [
                if (_dataSource.canVerifyJasmed && status == 'pending') ...[
                  ElevatedButton(
                    onPressed: () => _action('/dashboard/jasmed/${item['id']}/verify', 'Konfirmasi Verifikasi', 'Verifikasi tagihan ${item['service_type']}?'),
                    style: ElevatedButton.styleFrom(backgroundColor: const Color(0xFF2563EB), minimumSize: const Size(double.infinity, 36)),
                    child: const Text('Verifikasi', style: TextStyle(fontSize: 12)),
                  ),
                  const SizedBox(height: 6),
                ] else if (_dataSource.canDisburseJasmed && status == 'terverifikasi') ...[
                  ElevatedButton(
                    onPressed: () => _action('/dashboard/jasmed/${item['id']}/disburse', 'Konfirmasi Pencairan', 'Cairkan dana jasmed ${item['service_type']}?'),
                    style: ElevatedButton.styleFrom(backgroundColor: const Color(0xFF059669), minimumSize: const Size(double.infinity, 36)),
                    child: const Text('Cairkan Dana', style: TextStyle(fontSize: 12)),
                  ),
                  const SizedBox(height: 6),
                ],
                if (_dataSource.canEditJasmed || _dataSource.canDeleteJasmed)
                  Row(
                    children: [
                      if (_dataSource.canEditJasmed)
                        Expanded(
                          child: TextButton.icon(
                            onPressed: () => _openFormModal(item),
                            icon: const Icon(Icons.edit_outlined, size: 14, color: AppColors.primaryPine),
                            label: const Text('Ubah', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppColors.primaryPine)),
                            style: TextButton.styleFrom(backgroundColor: const Color(0xFFF1F5F9), minimumSize: const Size(0, 34), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10))),
                          ),
                        ),
                      if (_dataSource.canEditJasmed && _dataSource.canDeleteJasmed) const SizedBox(width: 8),
                      if (_dataSource.canDeleteJasmed)
                        Expanded(
                          child: OutlinedButton.icon(
                            onPressed: () => _action('/dashboard/jasmed/${item['id']}', 'Hapus Jasmed', 'Hapus tagihan ${item['service_type']}?', isDanger: true, method: 'DELETE'),
                            icon: const Icon(Icons.delete_outline_rounded, size: 14),
                            label: const Text('Hapus', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
                            style: OutlinedButton.styleFrom(foregroundColor: AppColors.dangerText, side: BorderSide(color: AppColors.dangerText.withValues(alpha: 0.3)), minimumSize: const Size(0, 34), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10))),
                          ),
                        ),
                    ],
                  ),
              ],
            ),
          ],
        ],
      ),
    );
  }
}
