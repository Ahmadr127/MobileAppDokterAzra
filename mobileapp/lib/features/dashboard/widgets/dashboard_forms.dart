import 'package:flutter/material.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/azra_theme.dart';
import '../../../core/widgets/azra_widgets.dart';

String _fmtDate(DateTime d) {
  final y = d.year.toString().padLeft(4, '0');
  final m = d.month.toString().padLeft(2, '0');
  final day = d.day.toString().padLeft(2, '0');
  return '$y-$m-$day';
}

Future<bool> showJasmedFormSheet(BuildContext context, ApiClient api) async {
  final ok = await showModalBottomSheet<bool>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
    builder: (ctx) => _JasmedFormSheet(api: api),
  );
  return ok == true;
}

class _JasmedFormSheet extends StatefulWidget {
  final ApiClient api;
  const _JasmedFormSheet({required this.api});

  @override
  State<_JasmedFormSheet> createState() => _JasmedFormSheetState();
}

class _JasmedFormSheetState extends State<_JasmedFormSheet> {
  final _formKey = GlobalKey<FormState>();
  final _serviceCtrl = TextEditingController();
  final _amountCtrl = TextEditingController();
  int? _doctorId;
  String? _doctorLabel;
  int? _patientId;
  String? _patientLabel;
  DateTime? _serviceDate;
  bool _saving = false;

  @override
  void dispose() {
    _serviceCtrl.dispose();
    _amountCtrl.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate() || _saving) return;
    if (_doctorId == null || _patientId == null || _serviceDate == null) {
      showAzraSnack(context, 'Pilih dokter, nama pasien, dan tanggal layanan.', isError: true);
      return;
    }
    setState(() => _saving = true);
    try {
      await widget.api.post('/dashboard/jasmed', body: {
        'doctor_id': _doctorId,
        'patient_id': _patientId,
        'service_type': _serviceCtrl.text.trim(),
        'amount': num.tryParse(_amountCtrl.text.trim()) ?? 0,
        'service_date': _fmtDate(_serviceDate!),
      });
      if (!mounted) return;
      Navigator.pop(context, true);
      showAzraSnack(context, 'Tagihan jasa medis baru berhasil ditambahkan.');
    } catch (e) {
      if (mounted) showAzraSnack(context, e.toString(), isError: true);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.fromLTRB(18, 14, 18, MediaQuery.of(context).viewInsets.bottom + 20),
      child: SingleChildScrollView(
        child: Form(
          key: _formKey,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const Text('Tambah Tagihan Jasa Medis Baru', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: AzraColors.dark)),
              const SizedBox(height: 14),
              InkWell(
                onTap: () async {
                  final picked = await showAzraSearchPicker(
                    context: context,
                    title: 'Pilih Dokter',
                    onSearch: (q) async {
                      final res = await widget.api.get('/dashboard/options/doctors', query: {if (q.isNotEmpty) 'q': q});
                      return List<Map<String, dynamic>>.from(res['data'] as List<dynamic>? ?? []);
                    },
                  );
                  if (picked != null) {
                    setState(() {
                      _doctorId = (picked['id'] as num).toInt();
                      _doctorLabel = picked['label']?.toString();
                    });
                  }
                },
                child: InputDecorator(
                  decoration: const InputDecoration(labelText: 'Dokter *', suffixIcon: Icon(Icons.search)),
                  child: Text(_doctorLabel ?? '- Pilih Dokter -', style: TextStyle(color: _doctorLabel == null ? const Color(0xFF94A3B8) : Colors.black87)),
                ),
              ),
              const SizedBox(height: 12),
              InkWell(
                onTap: () async {
                  final picked = await showAzraSearchPicker(
                    context: context,
                    title: 'Pilih Nama Pasien',
                    showSublabel: false,
                    onSearch: (q) async {
                      final res = await widget.api.get('/dashboard/options/patients', query: {if (q.isNotEmpty) 'q': q});
                      return List<Map<String, dynamic>>.from(res['data'] as List<dynamic>? ?? []);
                    },
                  );
                  if (picked != null) {
                    setState(() {
                      _patientId = (picked['id'] as num).toInt();
                      _patientLabel = picked['label']?.toString();
                    });
                  }
                },
                child: InputDecorator(
                  decoration: const InputDecoration(labelText: 'Nama Pasien *', suffixIcon: Icon(Icons.search)),
                  child: Text(_patientLabel ?? '- Pilih Nama Pasien -', style: TextStyle(color: _patientLabel == null ? const Color(0xFF94A3B8) : Colors.black87)),
                ),
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _serviceCtrl,
                decoration: const InputDecoration(labelText: 'Tindakan / Layanan Medis *'),
                validator: (v) => (v == null || v.trim().isEmpty) ? 'Wajib diisi' : null,
              ),
              const SizedBox(height: 12),
              InkWell(
                onTap: () async {
                  final now = DateTime.now();
                  final today = DateTime(now.year, now.month, now.day);
                  final picked = await showDatePicker(
                    context: context,
                    initialDate: _serviceDate ?? today,
                    firstDate: today,
                    lastDate: today.add(const Duration(days: 365)),
                  );
                  if (picked != null) setState(() => _serviceDate = picked);
                },
                child: InputDecorator(
                  decoration: const InputDecoration(labelText: 'Tanggal Layanan *', suffixIcon: Icon(Icons.calendar_today_outlined, size: 18)),
                  child: Text(_serviceDate != null ? _fmtDate(_serviceDate!) : 'Pilih tanggal layanan', style: TextStyle(color: _serviceDate == null ? const Color(0xFF94A3B8) : Colors.black87)),
                ),
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _amountCtrl,
                keyboardType: TextInputType.number,
                decoration: const InputDecoration(labelText: 'Nominal Jasa Medis (Rp) *'),
                validator: (v) => (v == null || num.tryParse(v.trim()) == null) ? 'Masukkan nominal valid' : null,
              ),
              const SizedBox(height: 16),
              AzraLoadingButton(label: 'Simpan Tagihan Jasmed', loading: _saving, backgroundColor: AzraColors.pine, onPressed: _submit),
            ],
          ),
        ),
      ),
    );
  }
}

Future<bool> showPatientFormSheet(BuildContext context, ApiClient api, {Map<String, dynamic>? existing}) async {
  final mrCtrl = TextEditingController(text: existing?['medical_record_no']?.toString() ?? '');
  final nameCtrl = TextEditingController(text: existing?['full_name']?.toString() ?? '');
  final ageCtrl = TextEditingController(text: existing?['age_years']?.toString() ?? '');
  final locCtrl = TextEditingController(text: existing?['location_label']?.toString() ?? '');
  final noteCtrl = TextEditingController(text: existing?['clinical_note']?.toString() ?? '');
  String careType = existing?['care_type']?.toString() ?? 'Rawat Inap';
  final formKey = GlobalKey<FormState>();
  bool saving = false;

  final ok = await showModalBottomSheet<bool>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
    builder: (ctx) => StatefulBuilder(
      builder: (ctx, setModalState) => Padding(
        padding: EdgeInsets.fromLTRB(18, 14, 18, MediaQuery.of(ctx).viewInsets.bottom + 20),
        child: SingleChildScrollView(
          child: Form(
            key: formKey,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(existing == null ? 'Tambah Data Pasien' : 'Edit Data Pasien', style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: AzraColors.dark)),
                const SizedBox(height: 12),
                TextFormField(controller: mrCtrl, decoration: const InputDecoration(labelText: 'No. Rekam Medis (RM) *'), validator: (v) => (v == null || v.trim().isEmpty) ? 'Wajib diisi' : null),
                const SizedBox(height: 10),
                TextFormField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Nama Lengkap Pasien *'), validator: (v) => (v == null || v.trim().isEmpty) ? 'Wajib diisi' : null),
                const SizedBox(height: 10),
                TextFormField(controller: ageCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Usia (Tahun) *'), validator: (v) => (int.tryParse(v ?? '') == null) ? 'Angka valid' : null),
                const SizedBox(height: 10),
                DropdownButtonFormField<String>(
                  initialValue: ['Rawat Inap', 'Rawat Jalan', 'IGD'].contains(careType) ? careType : 'Rawat Inap',
                  decoration: const InputDecoration(labelText: 'Jenis Perawatan *'),
                  items: const [
                    DropdownMenuItem(value: 'Rawat Inap', child: Text('Rawat Inap')),
                    DropdownMenuItem(value: 'Rawat Jalan', child: Text('Rawat Jalan')),
                    DropdownMenuItem(value: 'IGD', child: Text('IGD')),
                  ],
                  onChanged: (v) => setModalState(() => careType = v ?? 'Rawat Inap'),
                ),
                const SizedBox(height: 10),
                TextFormField(controller: locCtrl, decoration: const InputDecoration(labelText: 'Ruangan / Bed / Poli *'), validator: (v) => (v == null || v.trim().isEmpty) ? 'Wajib diisi' : null),
                const SizedBox(height: 10),
                TextFormField(controller: noteCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Catatan Klinis')),
                const SizedBox(height: 16),
                AzraLoadingButton(
                  label: existing == null ? 'Simpan Pasien' : 'Perbarui Pasien',
                  loading: saving,
                  backgroundColor: AzraColors.pine,
                  onPressed: () async {
                    if (!formKey.currentState!.validate() || saving) return;
                    setModalState(() => saving = true);
                    try {
                      final body = {
                        'medical_record_no': mrCtrl.text.trim(),
                        'full_name': nameCtrl.text.trim(),
                        'age_years': int.parse(ageCtrl.text.trim()),
                        'care_type': careType,
                        'location_label': locCtrl.text.trim(),
                        'clinical_note': noteCtrl.text.trim(),
                      };
                      if (existing == null) {
                        await api.post('/dashboard/patients', body: body);
                      } else {
                        await api.put('/dashboard/patients/${existing['id']}', body: body);
                      }
                      if (ctx.mounted) {
                        Navigator.pop(ctx, true);
                        showAzraSnack(context, existing == null ? 'Pasien berhasil ditambahkan.' : 'Data pasien diperbarui.');
                      }
                    } catch (e) {
                      if (ctx.mounted) showAzraSnack(context, e.toString(), isError: true);
                    } finally {
                      if (ctx.mounted) setModalState(() => saving = false);
                    }
                  },
                ),
              ],
            ),
          ),
        ),
      ),
    ),
  );
  return ok == true;
}

Future<bool> showVisitFormSheet(BuildContext context, ApiClient api) async {
  int? doctorId;
  String? doctorLabel;
  int? patientId;
  String? patientLabel;
  DateTime? visitDate;
  TimeOfDay visitTime = TimeOfDay.now();
  bool saving = false;

  final ok = await showModalBottomSheet<bool>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
    builder: (ctx) => StatefulBuilder(
      builder: (ctx, setModalState) => Padding(
        padding: EdgeInsets.fromLTRB(18, 14, 18, MediaQuery.of(ctx).viewInsets.bottom + 20),
        child: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const Text('Tambah Jadwal Visite Pasien', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: AzraColors.dark)),
              const SizedBox(height: 12),
              InkWell(
                onTap: () async {
                  final picked = await showAzraSearchPicker(
                    context: ctx,
                    title: 'Pilih Dokter Visite',
                    onSearch: (q) async {
                      final res = await api.get('/dashboard/options/doctors', query: {if (q.isNotEmpty) 'q': q});
                      return List<Map<String, dynamic>>.from(res['data'] as List<dynamic>? ?? []);
                    },
                  );
                  if (picked != null) {
                    setModalState(() {
                      doctorId = (picked['id'] as num).toInt();
                      doctorLabel = picked['label']?.toString();
                    });
                  }
                },
                child: InputDecorator(
                  decoration: const InputDecoration(labelText: 'Dokter *', suffixIcon: Icon(Icons.search)),
                  child: Text(doctorLabel ?? '- Pilih Dokter -', style: TextStyle(color: doctorLabel == null ? const Color(0xFF94A3B8) : Colors.black87)),
                ),
              ),
              const SizedBox(height: 10),
              InkWell(
                onTap: () async {
                  final picked = await showAzraSearchPicker(
                    context: ctx,
                    title: 'Pilih Pasien',
                    onSearch: (q) async {
                      final res = await api.get('/dashboard/options/patients', query: {if (q.isNotEmpty) 'q': q});
                      return List<Map<String, dynamic>>.from(res['data'] as List<dynamic>? ?? []);
                    },
                  );
                  if (picked != null) {
                    setModalState(() {
                      patientId = (picked['id'] as num).toInt();
                      patientLabel = picked['label']?.toString();
                    });
                  }
                },
                child: InputDecorator(
                  decoration: const InputDecoration(labelText: 'Pasien *', suffixIcon: Icon(Icons.search)),
                  child: Text(patientLabel ?? '- Pilih Pasien -', style: TextStyle(color: patientLabel == null ? const Color(0xFF94A3B8) : Colors.black87)),
                ),
              ),
              const SizedBox(height: 10),
              InkWell(
                onTap: () async {
                  final now = DateTime.now();
                  final today = DateTime(now.year, now.month, now.day);
                  final picked = await showDatePicker(
                    context: ctx,
                    initialDate: visitDate ?? today,
                    firstDate: today,
                    lastDate: today.add(const Duration(days: 365)),
                  );
                  if (picked != null) setModalState(() => visitDate = picked);
                },
                child: InputDecorator(
                  decoration: const InputDecoration(labelText: 'Tanggal Visite *', suffixIcon: Icon(Icons.calendar_today_outlined, size: 18)),
                  child: Text(visitDate != null ? _fmtDate(visitDate!) : 'Pilih tanggal visite', style: TextStyle(color: visitDate == null ? const Color(0xFF94A3B8) : Colors.black87)),
                ),
              ),
              const SizedBox(height: 10),
              InkWell(
                onTap: () async {
                  final picked = await showTimePicker(context: ctx, initialTime: visitTime);
                  if (picked != null) setModalState(() => visitTime = picked);
                },
                child: InputDecorator(
                  decoration: const InputDecoration(labelText: 'Jam Visite *', suffixIcon: Icon(Icons.schedule, size: 18)),
                  child: Text('${visitTime.hour.toString().padLeft(2, '0')}:${visitTime.minute.toString().padLeft(2, '0')}'),
                ),
              ),
              const SizedBox(height: 16),
              AzraLoadingButton(
                label: 'Simpan Jadwal Visite',
                loading: saving,
                backgroundColor: AzraColors.pine,
                onPressed: () async {
                  if (doctorId == null || patientId == null || visitDate == null) {
                    showAzraSnack(context, 'Lengkapi dokter, pasien, dan tanggal visite.', isError: true);
                    return;
                  }
                  setModalState(() => saving = true);
                  try {
                    final hh = visitTime.hour.toString().padLeft(2, '0');
                    final mm = visitTime.minute.toString().padLeft(2, '0');
                    await api.post('/dashboard/visits', body: {
                      'doctor_id': doctorId,
                      'patient_id': patientId,
                      'visit_date': _fmtDate(visitDate!),
                      'scheduled_time': '$hh:$mm',
                    });
                    if (ctx.mounted) {
                      Navigator.pop(ctx, true);
                      showAzraSnack(context, 'Jadwal visite pasien berhasil ditambahkan.');
                    }
                  } catch (e) {
                    if (ctx.mounted) showAzraSnack(context, e.toString(), isError: true);
                  } finally {
                    if (ctx.mounted) setModalState(() => saving = false);
                  }
                },
              ),
            ],
          ),
        ),
      ),
    ),
  );
  return ok == true;
}

Future<bool> showUserFormSheet(
  BuildContext context,
  ApiClient api, {
  required List<dynamic> roles,
  List<String> ksmOptions = const [],
  Map<String, dynamic>? existing,
}) async {
  final existingRoleIds = (existing?['role_ids'] as List<dynamic>? ?? []).map((e) => (e as num).toInt()).toList();
  int? selectedRoleId = existingRoleIds.isNotEmpty ? existingRoleIds.first : null;
  final nameCtrl = TextEditingController(text: existing?['name']?.toString() ?? '');
  final usernameCtrl = TextEditingController(text: existing?['username']?.toString() ?? '');
  final emailCtrl = TextEditingController(text: existing?['email']?.toString() ?? '');
  final passCtrl = TextEditingController();
  final docCodeCtrl = TextEditingController(text: existing?['doctor_code']?.toString() ?? '');
  final rawKsm = existing?['ksm_name']?.toString().trim() ?? '';
  final rawSpec = existing?['specialty']?.toString().trim() ?? '';
  final initialKsm = rawKsm.isNotEmpty ? rawKsm : rawSpec;
  final mergedKsmOptions = <String>{
    ...ksmOptions.map((e) => e.trim()).where((e) => e.isNotEmpty),
    if (initialKsm.isNotEmpty) initialKsm,
  }.toList()
    ..sort();
  String? selectedKsm = initialKsm.isNotEmpty ? initialKsm : null;
  bool isKsmChair = existing?['is_ksm_chair'] == true;
  bool obscurePass = true;
  bool saving = false;
  final formKey = GlobalKey<FormState>();

  bool isDoctorRole(int? roleId) {
    if (roleId == null) return false;
    final found = roles.cast<Map<String, dynamic>>().where((r) => (r['id'] as num).toInt() == roleId).firstOrNull;
    final rName = found?['name']?.toString() ?? '';
    return rName == 'dokter' || rName == 'ketua_ksm';
  }

  final ok = await showModalBottomSheet<bool>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
    builder: (ctx) => StatefulBuilder(
      builder: (ctx, setModalState) {
        final showDoctorFields = isDoctorRole(selectedRoleId);
        return Padding(
          padding: EdgeInsets.fromLTRB(18, 14, 18, MediaQuery.of(ctx).viewInsets.bottom + 20),
          child: SingleChildScrollView(
            child: Form(
              key: formKey,
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(existing == null ? 'Tambah Akun User Baru' : 'Edit Akun User', style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: AzraColors.dark)),
                  const SizedBox(height: 12),
                  DropdownButtonFormField<int>(
                    initialValue: selectedRoleId,
                    decoration: const InputDecoration(labelText: '1. Pilih Role (Satu Role) *'),
                    items: roles.map((r) {
                      final m = r as Map<String, dynamic>;
                      return DropdownMenuItem<int>(
                        value: (m['id'] as num).toInt(),
                        child: Text(m['display_name']?.toString() ?? '-'),
                      );
                    }).toList(),
                    onChanged: (v) {
                      setModalState(() {
                        selectedRoleId = v;
                        final found = roles.cast<Map<String, dynamic>>().where((r) => (r['id'] as num).toInt() == v).firstOrNull;
                        if (found?['name'] == 'ketua_ksm') isKsmChair = true;
                      });
                    },
                    validator: (v) => v == null ? 'Pilih 1 role terlebih dahulu' : null,
                  ),
                  const SizedBox(height: 10),
                  TextFormField(controller: nameCtrl, decoration: const InputDecoration(labelText: '2. Nama Lengkap & Gelar *'), validator: (v) => (v == null || v.trim().isEmpty) ? 'Wajib diisi' : null),
                  const SizedBox(height: 10),
                  TextFormField(controller: usernameCtrl, decoration: const InputDecoration(labelText: 'Username *'), validator: (v) => (v == null || v.trim().isEmpty) ? 'Wajib diisi' : null),
                  const SizedBox(height: 10),
                  TextFormField(controller: emailCtrl, keyboardType: TextInputType.emailAddress, decoration: const InputDecoration(labelText: 'Email *'), validator: (v) => (v == null || !v.contains('@')) ? 'Email tidak valid' : null),
                  const SizedBox(height: 10),
                  TextFormField(
                    controller: passCtrl,
                    obscureText: obscurePass,
                    decoration: InputDecoration(
                      labelText: existing == null ? '3. Kata Sandi Awal *' : 'Kata Sandi Baru (Opsional)',
                      helperText: existing == null ? 'Saran sandi awal: rsazra' : null,
                      suffixIcon: IconButton(
                        icon: Icon(obscurePass ? Icons.visibility_off_outlined : Icons.visibility_outlined),
                        onPressed: () => setModalState(() => obscurePass = !obscurePass),
                      ),
                    ),
                    validator: (v) {
                      if (existing == null && (v == null || v.length < 6)) return 'Minimal 6 karakter';
                      if (v != null && v.isNotEmpty && v.length < 6) return 'Minimal 6 karakter';
                      return null;
                    },
                  ),
                  if (existing == null) ...[
                    const SizedBox(height: 6),
                    Align(
                      alignment: Alignment.centerLeft,
                      child: ActionChip(
                        avatar: const Icon(Icons.key_rounded, size: 16, color: AzraColors.pine),
                        label: const Text('Gunakan "rsazra"', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: AzraColors.pine)),
                        backgroundColor: AzraColors.pine.withValues(alpha: 0.08),
                        side: BorderSide(color: AzraColors.pine.withValues(alpha: 0.25)),
                        onPressed: () => setModalState(() => passCtrl.text = 'rsazra'),
                      ),
                    ),
                  ],
                  if (showDoctorFields) ...[
                    const SizedBox(height: 12),
                    const Text('Profil Dokter & KSM', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: AzraColors.pine)),
                    const SizedBox(height: 8),
                    TextFormField(controller: docCodeCtrl, decoration: const InputDecoration(labelText: 'Kode Dokter *'), validator: (v) => (v == null || v.trim().isEmpty) ? 'Wajib diisi' : null),
                    const SizedBox(height: 8),
                    DropdownButtonFormField<String>(
                      initialValue: selectedKsm,
                      isExpanded: true,
                      decoration: const InputDecoration(labelText: 'KSM *'),
                      hint: const Text('-- Pilih KSM Terdaftar --'),
                      items: mergedKsmOptions
                          .map((ksm) => DropdownMenuItem<String>(value: ksm, child: Text(ksm, overflow: TextOverflow.ellipsis)))
                          .toList(),
                      onChanged: (v) => setModalState(() => selectedKsm = v),
                      validator: (v) => (v == null || v.trim().isEmpty) ? 'KSM wajib dipilih' : null,
                    ),
                    SwitchListTile.adaptive(
                      contentPadding: EdgeInsets.zero,
                      title: const Text('Ketua KSM', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w600)),
                      value: isKsmChair,
                      onChanged: (v) => setModalState(() => isKsmChair = v),
                    ),
                  ],
                  const SizedBox(height: 14),
                  AzraLoadingButton(
                    label: existing == null ? 'Buat Akun User' : 'Simpan Perubahan',
                    loading: saving,
                    backgroundColor: AzraColors.pine,
                    onPressed: () async {
                      if (!formKey.currentState!.validate() || saving) return;
                      setModalState(() => saving = true);
                      try {
                        final body = <String, dynamic>{
                          'name': nameCtrl.text.trim(),
                          'username': usernameCtrl.text.trim(),
                          'email': emailCtrl.text.trim(),
                          'roles': [selectedRoleId],
                          if (passCtrl.text.isNotEmpty) 'password': passCtrl.text,
                          if (showDoctorFields) ...{
                            'doctor_code': docCodeCtrl.text.trim(),
                            'specialty': selectedKsm ?? '',
                            'ksm_name': selectedKsm ?? '',
                            'is_ksm_chair': isKsmChair,
                          },
                        };
                        if (existing == null) {
                          await api.post('/dashboard/users', body: body);
                        } else {
                          await api.put('/dashboard/users/${existing['id']}', body: body);
                        }
                        if (ctx.mounted) {
                          Navigator.pop(ctx, true);
                          showAzraSnack(context, existing == null ? 'Akun user berhasil dibuat.' : 'Akun user berhasil diperbarui.');
                        }
                      } catch (e) {
                        if (ctx.mounted) showAzraSnack(context, e.toString(), isError: true);
                      } finally {
                        if (ctx.mounted) setModalState(() => saving = false);
                      }
                    },
                  ),
                ],
              ),
            ),
          ),
        );
      },
    ),
  );
  return ok == true;
}

Future<bool> showRoleFormSheet(
  BuildContext context,
  ApiClient api, {
  required List<dynamic> permissions,
  Map<String, dynamic>? existing,
}) async {
  final nameCtrl = TextEditingController(text: existing?['display_name']?.toString() ?? '');
  final descCtrl = TextEditingController(text: existing?['description']?.toString() ?? '');
  final selectedPermIds = <int>{
    ...((existing?['permission_ids'] as List<dynamic>? ?? []).map((e) => (e as num).toInt())),
  };
  bool saving = false;
  final formKey = GlobalKey<FormState>();

  final grouped = <String, List<Map<String, dynamic>>>{};
  for (final p in permissions) {
    final m = p as Map<String, dynamic>;
    final g = m['group']?.toString() ?? 'Lainnya';
    grouped.putIfAbsent(g, () => []).add(m);
  }

  final ok = await showModalBottomSheet<bool>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
    builder: (ctx) => StatefulBuilder(
      builder: (ctx, setModalState) => DraggableScrollableSheet(
        expand: false,
        initialChildSize: 0.8,
        maxChildSize: 0.94,
        builder: (_, scrollCtrl) => Padding(
          padding: EdgeInsets.fromLTRB(18, 14, 18, MediaQuery.of(ctx).viewInsets.bottom + 18),
          child: Form(
            key: formKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(existing == null ? 'Tambah Role Baru' : 'Edit Role & Hak Akses', style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: AzraColors.dark)),
                const SizedBox(height: 10),
                TextFormField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Nama Tampilan Role *'), validator: (v) => (v == null || v.trim().isEmpty) ? 'Wajib diisi' : null),
                const SizedBox(height: 8),
                TextFormField(controller: descCtrl, decoration: const InputDecoration(labelText: 'Deskripsi')),
                const SizedBox(height: 10),
                const Text('Hak Akses (Permission)', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: AzraColors.pine)),
                const SizedBox(height: 6),
                Expanded(
                  child: ListView(
                    controller: scrollCtrl,
                    children: grouped.entries.map((entry) {
                      return Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Padding(
                            padding: const EdgeInsets.only(top: 8, bottom: 4),
                            child: Text(entry.key.toUpperCase(), style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: Color(0xFF64748B))),
                          ),
                          ...entry.value.map((p) {
                            final pid = (p['id'] as num).toInt();
                            return CheckboxListTile(
                              dense: true,
                              contentPadding: EdgeInsets.zero,
                              activeColor: AzraColors.pine,
                              value: selectedPermIds.contains(pid),
                              title: Text(p['description']?.toString() ?? p['name'].toString(), style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600)),
                              subtitle: Text(p['name']?.toString() ?? '', style: const TextStyle(fontSize: 10.5, color: Color(0xFF94A3B8))),
                              onChanged: (checked) {
                                setModalState(() {
                                  if (checked == true) {
                                    selectedPermIds.add(pid);
                                  } else {
                                    selectedPermIds.remove(pid);
                                  }
                                });
                              },
                            );
                          }),
                        ],
                      );
                    }).toList(),
                  ),
                ),
                const SizedBox(height: 10),
                AzraLoadingButton(
                  label: existing == null ? 'Simpan Role' : 'Simpan Perubahan Role',
                  loading: saving,
                  backgroundColor: AzraColors.pine,
                  onPressed: () async {
                    if (!formKey.currentState!.validate() || saving) return;
                    setModalState(() => saving = true);
                    try {
                      final body = {
                        'display_name': nameCtrl.text.trim(),
                        'description': descCtrl.text.trim(),
                        'permissions': selectedPermIds.toList(),
                      };
                      if (existing == null) {
                        await api.post('/dashboard/roles', body: body);
                      } else {
                        await api.put('/dashboard/roles/${existing['id']}', body: body);
                      }
                      if (ctx.mounted) {
                        Navigator.pop(ctx, true);
                        showAzraSnack(context, existing == null ? 'Role berhasil ditambahkan.' : 'Role berhasil diperbarui.');
                      }
                    } catch (e) {
                      if (ctx.mounted) showAzraSnack(context, e.toString(), isError: true);
                    } finally {
                      if (ctx.mounted) setModalState(() => saving = false);
                    }
                  },
                ),
              ],
            ),
          ),
        ),
      ),
    ),
  );
  return ok == true;
}

Future<bool> showWorkflowFormSheet(
  BuildContext context,
  ApiClient api, {
  required List<dynamic> roles,
  Map<String, dynamic>? existing,
}) async {
  final nameCtrl = TextEditingController(text: existing?['name']?.toString() ?? '');
  final descCtrl = TextEditingController(text: existing?['description']?.toString() ?? '');
  bool isActive = existing?['is_active'] ?? true;
  bool isDefault = existing?['is_default'] ?? false;
  final existingSteps = (existing?['steps'] as List<dynamic>? ?? []);
  final steps = existingSteps.isNotEmpty
      ? existingSteps.map((s) => <String, dynamic>{
            'name': s['name']?.toString() ?? '',
            'role_id': (s['role_id'] as num?)?.toInt(),
          }).toList()
      : <Map<String, dynamic>>[
          {'name': 'Persetujuan Tahap 1', 'role_id': null},
        ];
  bool saving = false;
  final formKey = GlobalKey<FormState>();

  final ok = await showModalBottomSheet<bool>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
    builder: (ctx) => StatefulBuilder(
      builder: (ctx, setModalState) => DraggableScrollableSheet(
        expand: false,
        initialChildSize: 0.78,
        maxChildSize: 0.94,
        builder: (_, scrollCtrl) => Padding(
          padding: EdgeInsets.fromLTRB(18, 14, 18, MediaQuery.of(ctx).viewInsets.bottom + 18),
          child: Form(
            key: formKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(existing == null ? 'Tambah Workflow Approval' : 'Edit Workflow Approval', style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: AzraColors.dark)),
                const SizedBox(height: 10),
                Expanded(
                  child: ListView(
                    controller: scrollCtrl,
                    children: [
                      TextFormField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Nama Workflow *'), validator: (v) => (v == null || v.trim().isEmpty) ? 'Wajib diisi' : null),
                      const SizedBox(height: 8),
                      TextFormField(controller: descCtrl, decoration: const InputDecoration(labelText: 'Deskripsi')),
                      SwitchListTile.adaptive(
                        contentPadding: EdgeInsets.zero,
                        title: const Text('Workflow Aktif', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w600)),
                        value: isActive,
                        onChanged: (v) => setModalState(() => isActive = v),
                      ),
                      SwitchListTile.adaptive(
                        contentPadding: EdgeInsets.zero,
                        title: const Text('Jadikan Workflow Default', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w600)),
                        value: isDefault,
                        onChanged: (v) => setModalState(() => isDefault = v),
                      ),
                      const SizedBox(height: 8),
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          const Text('Tahapan Persetujuan', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: AzraColors.pine)),
                          TextButton.icon(
                            onPressed: () => setModalState(() => steps.add({'name': 'Tahap ${steps.length + 1}', 'role_id': null})),
                            icon: const Icon(Icons.add, size: 16),
                            label: const Text('Tambah Tahap'),
                          ),
                        ],
                      ),
                      ...steps.asMap().entries.map((entry) {
                        final idx = entry.key;
                        final st = entry.value;
                        return Container(
                          margin: const EdgeInsets.only(bottom: 10),
                          padding: const EdgeInsets.all(10),
                          decoration: BoxDecoration(
                            color: const Color(0xFFF8FAFC),
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(color: AzraColors.border),
                          ),
                          child: Column(
                            children: [
                              Row(
                                children: [
                                  Text('Tahap ${idx + 1}', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800)),
                                  const Spacer(),
                                  if (steps.length > 1)
                                    IconButton(
                                      icon: const Icon(Icons.delete_outline, color: Color(0xFFE11D48), size: 18),
                                      onPressed: () => setModalState(() => steps.removeAt(idx)),
                                    ),
                                ],
                              ),
                              TextFormField(
                                initialValue: st['name']?.toString() ?? '',
                                decoration: const InputDecoration(labelText: 'Nama Tahap *', isDense: true),
                                onChanged: (v) => st['name'] = v,
                                validator: (v) => (v == null || v.trim().isEmpty) ? 'Wajib diisi' : null,
                              ),
                              const SizedBox(height: 8),
                              DropdownButtonFormField<int>(
                                initialValue: st['role_id'] as int?,
                                decoration: const InputDecoration(labelText: 'Role Approver *', isDense: true),
                                items: roles.map((r) {
                                  final m = r as Map<String, dynamic>;
                                  return DropdownMenuItem<int>(
                                    value: (m['id'] as num).toInt(),
                                    child: Text(m['display_name']?.toString() ?? '-'),
                                  );
                                }).toList(),
                                onChanged: (v) => setModalState(() => st['role_id'] = v),
                                validator: (v) => v == null ? 'Pilih role' : null,
                              ),
                            ],
                          ),
                        );
                      }),
                    ],
                  ),
                ),
                const SizedBox(height: 10),
                AzraLoadingButton(
                  label: existing == null ? 'Simpan Workflow' : 'Perbarui Workflow',
                  loading: saving,
                  backgroundColor: AzraColors.pine,
                  onPressed: () async {
                    if (!formKey.currentState!.validate() || saving) return;
                    setModalState(() => saving = true);
                    try {
                      final body = {
                        'name': nameCtrl.text.trim(),
                        'description': descCtrl.text.trim(),
                        'is_active': isActive,
                        'is_default': isDefault,
                        'steps': steps,
                      };
                      if (existing == null) {
                        await api.post('/dashboard/workflows', body: body);
                      } else {
                        await api.put('/dashboard/workflows/${existing['id']}', body: body);
                      }
                      if (ctx.mounted) {
                        Navigator.pop(ctx, true);
                        showAzraSnack(context, existing == null ? 'Workflow berhasil ditambahkan.' : 'Workflow berhasil diperbarui.');
                      }
                    } catch (e) {
                      if (ctx.mounted) showAzraSnack(context, e.toString(), isError: true);
                    } finally {
                      if (ctx.mounted) setModalState(() => saving = false);
                    }
                  },
                ),
              ],
            ),
          ),
        ),
      ),
    ),
  );
  return ok == true;
}
