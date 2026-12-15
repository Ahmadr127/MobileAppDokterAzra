import 'package:flutter/material.dart';
import '../../core/network/api_client.dart';
import '../../core/theme/azra_theme.dart';
import '../../core/widgets/azra_widgets.dart';
import '../../models/app_models.dart';

class DashboardShell extends StatefulWidget {
  final ApiClient api;
  final UserProfile user;
  final VoidCallback onLogout;

  const DashboardShell({
    super.key,
    required this.api,
    required this.user,
    required this.onLogout,
  });

  @override
  State<DashboardShell> createState() => _DashboardShellState();
}

class _DashboardShellState extends State<DashboardShell> {
  String _section = 'home';
  bool _loading = true;
  bool _summaryExpanded = true;
  Map<String, dynamic> _summary = {};
  List<dynamic> _items = [];
  Map<String, dynamic> _counts = {};
  String _statusFilter = '';
  String _searchQuery = '';
  int? _busyId;

  @override
  void initState() {
    super.initState();
    _loadCurrentSection();
  }

  Future<void> _loadCurrentSection() async {
    setState(() => _loading = true);
    try {
      if (_section == 'home') {
        _summary = await widget.api.get('/dashboard/summary');
      } else if (_section == 'leaves') {
        final res = await widget.api.get('/dashboard/leaves', query: {
          if (_statusFilter.isNotEmpty) 'status': _statusFilter,
          if (_searchQuery.length >= 2) 'search': _searchQuery,
        });
        _counts = res['counts'] as Map<String, dynamic>? ?? {};
        _items = res['data'] as List<dynamic>? ?? [];
      } else if (_section == 'leave_reports') {
        final res = await widget.api.get('/dashboard/leave-reports', query: {
          'period': 'all',
          if (_statusFilter.isNotEmpty) 'status': _statusFilter,
          if (_searchQuery.length >= 2) 'search': _searchQuery,
        });
        _summary = res['summary'] as Map<String, dynamic>? ?? {};
        _items = res['data'] as List<dynamic>? ?? [];
      } else if (_section == 'jasmed') {
        final res = await widget.api.get('/dashboard/jasmed', query: {
          if (_statusFilter.isNotEmpty) 'status': _statusFilter,
          if (_searchQuery.length >= 2) 'search': _searchQuery,
        });
        _counts = res['counts'] as Map<String, dynamic>? ?? {};
        _items = res['data'] as List<dynamic>? ?? [];
      } else if (_section == 'patients') {
        final res = await widget.api.get('/dashboard/patients', query: {
          if (_searchQuery.length >= 2) 'search': _searchQuery,
        });
        _items = res['data'] as List<dynamic>? ?? [];
      } else if (_section == 'visits') {
        final res = await widget.api.get('/dashboard/visits', query: {
          if (_statusFilter.isNotEmpty) 'status': _statusFilter,
          if (_searchQuery.length >= 2) 'search': _searchQuery,
        });
        _counts = res['counts'] as Map<String, dynamic>? ?? {};
        _items = res['data'] as List<dynamic>? ?? [];
      } else if (_section == 'users') {
        final res = await widget.api.get('/dashboard/users', query: {
          if (_searchQuery.length >= 2) 'search': _searchQuery,
        });
        _items = res['data'] as List<dynamic>? ?? [];
      } else if (_section == 'roles') {
        final res = await widget.api.get('/dashboard/roles');
        _items = res['data'] as List<dynamic>? ?? [];
      } else if (_section == 'workflows') {
        final res = await widget.api.get('/dashboard/workflows');
        _items = res['data'] as List<dynamic>? ?? [];
      }
      if (mounted) setState(() {});
    } catch (e) {
      if (mounted) showAzraSnack(context, e.toString(), isError: true);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  void _switchSection(String section) {
    Navigator.pop(context);
    setState(() {
      _section = section;
      _statusFilter = '';
      _searchQuery = '';
      _items = [];
    });
    _loadCurrentSection();
  }

  Future<void> _logout() async {
    try {
      await widget.api.post('/auth/logout');
    } catch (_) {}
    await widget.api.clearToken();
    if (mounted) widget.onLogout();
  }

  Future<void> _approveLeave(int id) async {
    setState(() => _busyId = id);
    try {
      await widget.api.post('/dashboard/leaves/$id/approve');
      if (mounted) showAzraSnack(context, 'Pengajuan cuti disetujui.');
      await _loadCurrentSection();
    } catch (e) {
      if (mounted) showAzraSnack(context, e.toString(), isError: true);
    } finally {
      if (mounted) setState(() => _busyId = null);
    }
  }

  Future<void> _rejectLeave(int id) async {
    final ctrl = TextEditingController();
    final formKey = GlobalKey<FormState>();
    final note = await showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Tolak Pengajuan Cuti', style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold)),
        content: Form(
          key: formKey,
          child: TextFormField(
            controller: ctrl,
            maxLines: 3,
            maxLength: 500,
            decoration: const InputDecoration(hintText: 'Catatan penolakan (5-500 karakter)...'),
            validator: (v) {
              final len = (v ?? '').trim().length;
              if (len < 5) return 'Minimal 5 karakter.';
              if (len > 500) return 'Maksimal 500 karakter.';
              return null;
            },
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Batal')),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: const Color(0xFFE11D48), foregroundColor: Colors.white),
            onPressed: () {
              if (formKey.currentState!.validate()) Navigator.pop(ctx, ctrl.text.trim());
            },
            child: const Text('Tolak Cuti'),
          ),
        ],
      ),
    );
    if (note == null) return;
    setState(() => _busyId = id);
    try {
      await widget.api.post('/dashboard/leaves/$id/reject', body: {'reviewer_note': note});
      if (mounted) showAzraSnack(context, 'Pengajuan cuti ditolak.');
      await _loadCurrentSection();
    } catch (e) {
      if (mounted) showAzraSnack(context, e.toString(), isError: true);
    } finally {
      if (mounted) setState(() => _busyId = null);
    }
  }

  String _titleForSection() {
    switch (_section) {
      case 'leaves':
        return 'Persetujuan Cuti Dokter';
      case 'leave_reports':
        return 'Laporan Cuti Dokter';
      case 'jasmed':
        return 'Manajemen Jasmed';
      case 'patients':
        return 'Data Pasien';
      case 'visits':
        return 'Jadwal Pasien';
      case 'users':
        return 'Manajemen User';
      case 'roles':
        return 'Manajemen Role';
      case 'workflows':
        return 'Workflow Approval';
      default:
        return 'Dashboard RS Azra';
    }
  }

  @override
  Widget build(BuildContext context) {
    final u = widget.user;
    return Scaffold(
      appBar: AppBar(
        title: Text(_titleForSection(), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
        actions: [
          IconButton(icon: const Icon(Icons.refresh), onPressed: _loadCurrentSection),
        ],
      ),
      drawer: Drawer(
        child: SafeArea(
          child: Column(
            children: [
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(16),
                color: AzraColors.dark,
                child: Row(
                  children: [
                    Container(
                      width: 42,
                      height: 42,
                      padding: const EdgeInsets.all(6),
                      decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(12)),
                      child: Image.asset('assets/images/logo.png', fit: BoxFit.contain),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(u.name, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 14)),
                          Text(u.username, style: const TextStyle(color: Color(0xFFA7F3D0), fontSize: 11)),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              Expanded(
                child: ListView(
                  padding: const EdgeInsets.symmetric(vertical: 8),
                  children: [
                    _navTile('Dashboard', Icons.home_outlined, 'home'),
                    if (u.hasPermission('leave:view') || u.hasPermission('leave:report')) ...[
                      _sectionLabel('MANAJEMEN CUTI'),
                      if (u.hasPermission('leave:view')) _navTile('Persetujuan Cuti Dokter', Icons.check_circle_outline, 'leaves'),
                      if (u.hasPermission('leave:report')) _navTile('Laporan Cuti Dokter', Icons.bar_chart_outlined, 'leave_reports'),
                    ],
                    if (u.hasPermission('patient:view') || u.hasPermission('visit:view')) ...[
                      _sectionLabel('PELAYANAN PASIEN'),
                      if (u.hasPermission('patient:view')) _navTile('Data Pasien', Icons.person_outline, 'patients'),
                      if (u.hasPermission('visit:view')) _navTile('Jadwal Pasien', Icons.calendar_today_outlined, 'visits'),
                    ],
                    if (u.hasPermission('jasmed:view')) ...[
                      _sectionLabel('JASA MEDIS'),
                      _navTile('Manajemen Jasmed', Icons.payments_outlined, 'jasmed'),
                    ],
                    if (u.hasPermission('user:view') || u.hasPermission('role:view')) ...[
                      _sectionLabel('MANAJEMEN AKSES'),
                      if (u.hasPermission('user:view')) _navTile('Manajemen User', Icons.group_outlined, 'users'),
                      if (u.hasPermission('role:view')) _navTile('Manajemen Role', Icons.shield_outlined, 'roles'),
                    ],
                    if (u.hasPermission('workflow:view')) ...[
                      _sectionLabel('PENGATURAN'),
                      _navTile('Workflow Approval', Icons.account_tree_outlined, 'workflows'),
                    ],
                  ],
                ),
              ),
              const Divider(height: 1),
              ListTile(
                leading: const Icon(Icons.logout, color: Color(0xFFE11D48)),
                title: const Text('Keluar', style: TextStyle(color: Color(0xFFE11D48), fontWeight: FontWeight.w700, fontSize: 13)),
                onTap: _logout,
              ),
            ],
          ),
        ),
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : RefreshIndicator(
              onRefresh: _loadCurrentSection,
              child: _buildBody(),
            ),
    );
  }

  Widget _sectionLabel(String text) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 14, 16, 4),
      child: Text(text, style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: AzraColors.pine, letterSpacing: 0.8)),
    );
  }

  Widget _navTile(String label, IconData icon, String key) {
    final selected = _section == key;
    return ListTile(
      dense: true,
      selected: selected,
      selectedTileColor: AzraColors.mint,
      leading: Icon(icon, size: 20, color: selected ? AzraColors.pine : const Color(0xFF475569)),
      title: Text(label, style: TextStyle(fontSize: 13, fontWeight: selected ? FontWeight.w800 : FontWeight.w600, color: selected ? AzraColors.pine : const Color(0xFF1E293B))),
      onTap: () => _switchSection(key),
    );
  }

  Widget _buildBody() {
    if (_section == 'home') {
      final leaves = _summary['leaves'] as Map<String, dynamic>?;
      final jasmed = _summary['jasmed'] as Map<String, dynamic>?;
      return ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text('Ringkasan Operasional', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
              TextButton.icon(
                onPressed: () => setState(() => _summaryExpanded = !_summaryExpanded),
                icon: Icon(_summaryExpanded ? Icons.expand_less : Icons.expand_more, size: 18),
                label: Text(_summaryExpanded ? 'Tutup Ringkasan' : 'Tampilkan Ringkasan', style: const TextStyle(fontSize: 12)),
              ),
            ],
          ),
          if (_summaryExpanded) ...[
            if (leaves != null) ...[
              _kpiCard('Cuti Diproses', '${leaves['pending'] ?? 0}', const Color(0xFFD97706)),
              const SizedBox(height: 8),
              _kpiCard('Cuti Disetujui', '${leaves['approved'] ?? 0}', const Color(0xFF059669)),
              const SizedBox(height: 8),
              _kpiCard('Cuti Ditolak', '${leaves['rejected'] ?? 0}', const Color(0xFFE11D48)),
              const SizedBox(height: 8),
              _kpiCard('Cuti Dibatalkan', '${leaves['cancelled'] ?? 0}', const Color(0xFF475569)),
              const SizedBox(height: 8),
            ],
            if (jasmed != null) ...[
              _kpiCard('Total Item Jasmed', '${jasmed['total_items'] ?? 0}', AzraColors.pine),
              const SizedBox(height: 8),
            ],
            if (_summary.containsKey('users_count')) ...[
              _kpiCard('Total Akun User', '${_summary['users_count'] ?? 0}', AzraColors.dark),
              const SizedBox(height: 8),
            ],
            if (_summary.containsKey('patients_count'))
              _kpiCard('Total Data Pasien', '${_summary['patients_count'] ?? 0}', AzraColors.pine),
          ],
        ],
      );
    }

    if (_section == 'leaves') {
      return Column(
        children: [
          _buildFilterHeader([
            _filterChip('Semua (${_counts['all'] ?? 0})', ''),
            _filterChip('Proses (${_counts['pending'] ?? 0})', 'pending'),
            _filterChip('Disetujui (${_counts['disetujui'] ?? 0})', 'disetujui'),
            _filterChip('Ditolak (${_counts['ditolak'] ?? 0})', 'ditolak'),
            _filterChip('Dibatalkan (${_counts['dibatalkan'] ?? 0})', 'dibatalkan'),
          ]),
          Expanded(
            child: ListView.separated(
              padding: const EdgeInsets.all(16),
              itemCount: _items.length,
              separatorBuilder: (_, _) => const SizedBox(height: 10),
              itemBuilder: (_, idx) {
                final l = _items[idx] as Map<String, dynamic>;
                final id = (l['id'] as num).toInt();
                final canApprove = l['can_approve'] == true;
                final busy = _busyId == id;
                return AzraCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Expanded(child: Text(l['doctor_name']?.toString() ?? '-', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13))),
                          AzraBadge.forStatus(l['status']?.toString() ?? 'pending'),
                        ],
                      ),
                      const SizedBox(height: 4),
                      Text('${l['start_date']} s/d ${l['end_date']} (${l['duration_days']} Hari)', style: const TextStyle(fontSize: 12, color: Color(0xFF475569))),
                      Text('Poli: ${l['poli_replacement'] ?? '-'} • IGD: ${l['igd_replacement'] ?? '-'} • Visite: ${l['visite_replacement'] ?? '-'}', style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                      if (canApprove) ...[
                        const SizedBox(height: 10),
                        Row(
                          children: [
                            Expanded(
                              child: AzraLoadingButton(
                                label: 'Setuju',
                                loading: busy,
                                backgroundColor: const Color(0xFF059669),
                                onPressed: () => _approveLeave(id),
                              ),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: OutlinedButton(
                                onPressed: busy ? null : () => _rejectLeave(id),
                                style: OutlinedButton.styleFrom(
                                  foregroundColor: const Color(0xFFE11D48),
                                  side: const BorderSide(color: Color(0xFFFDA4AF)),
                                  padding: const EdgeInsets.symmetric(vertical: 12),
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                                ),
                                child: const Text('Tolak', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12)),
                              ),
                            ),
                          ],
                        ),
                      ],
                    ],
                  ),
                );
              },
            ),
          ),
        ],
      );
    }

    return ListView.separated(
      padding: const EdgeInsets.all(16),
      itemCount: _items.length,
      separatorBuilder: (_, _) => const SizedBox(height: 10),
      itemBuilder: (_, idx) {
        final item = _items[idx] as Map<String, dynamic>;
        final title = item['doctor_name'] ?? item['full_name'] ?? item['name'] ?? item['display_name'] ?? item['patient_name'] ?? '-';
        final sub = item['service_type'] ?? item['username'] ?? item['specialty'] ?? item['description'] ?? item['visit_date'] ?? '';
        return AzraCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(title.toString(), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
              if (sub.toString().isNotEmpty) ...[
                const SizedBox(height: 4),
                Text(sub.toString(), style: const TextStyle(fontSize: 12, color: Color(0xFF64748B))),
              ],
            ],
          ),
        );
      },
    );
  }

  Widget _kpiCard(String label, String value, Color color) {
    return AzraCard(
      accentColor: color,
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
          Text(value, style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: color)),
        ],
      ),
    );
  }

  Widget _buildFilterHeader(List<Widget> chips) {
    return Container(
      color: Colors.white,
      padding: const EdgeInsets.fromLTRB(16, 10, 16, 10),
      width: double.infinity,
      child: Wrap(spacing: 6, runSpacing: 6, children: chips),
    );
  }

  Widget _filterChip(String label, String val) {
    final active = _statusFilter == val;
    return ChoiceChip(
      label: Text(label, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: active ? Colors.white : const Color(0xFF334155))),
      selected: active,
      selectedColor: AzraColors.pine,
      backgroundColor: const Color(0xFFF1F5F9),
      showCheckmark: false,
      onSelected: (_) {
        setState(() => _statusFilter = val);
        _loadCurrentSection();
      },
    );
  }
}
