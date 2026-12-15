import 'dart:async';
import 'package:flutter/material.dart';
import '../../core/network/api_client.dart';
import '../../core/theme/azra_theme.dart';
import '../../core/widgets/azra_widgets.dart';
import '../../models/app_models.dart';
import 'dashboard_forms.dart';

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
  Map<String, dynamic> _amounts = {};
  List<dynamic> _roleSummary = [];
  int _totalUsers = 0;
  int _trashedCount = 0;
  int _unreadNotifications = 0;
  String _statusFilter = '';
  String _searchQuery = '';
  final String _reportPeriod = 'all';
  int? _busyId;
  Timer? _searchDebounce;
  final _searchCtrl = TextEditingController();

  bool get _isManager => widget.user.hasRole('manajer');
  bool get _isDirektur => widget.user.hasRole('direktur');

  @override
  void initState() {
    super.initState();
    _loadCurrentSection();
  }

  @override
  void dispose() {
    _searchDebounce?.cancel();
    _searchCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadCurrentSection() async {
    setState(() => _loading = true);
    try {
      if (_section == 'home') {
        _summary = await widget.api.get('/dashboard/summary');
        _unreadNotifications = (_summary['unread_notifications'] as num?)?.toInt() ?? 0;
      } else if (_section == 'leaves') {
        final res = await widget.api.get('/dashboard/leaves', query: {
          if (_statusFilter.isNotEmpty) 'status': _statusFilter,
          if (_searchQuery.length >= 2) 'search': _searchQuery,
        });
        _counts = res['counts'] as Map<String, dynamic>? ?? {};
        _items = res['data'] as List<dynamic>? ?? [];
      } else if (_section == 'leave_reports') {
        final res = await widget.api.get('/dashboard/leave-reports', query: {
          'period': _reportPeriod,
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
        _amounts = res['amounts'] as Map<String, dynamic>? ?? {};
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
          if (_statusFilter.isNotEmpty) 'role': _statusFilter,
          if (_searchQuery.length >= 2) 'search': _searchQuery,
        });
        _totalUsers = (res['total_users'] as num?)?.toInt() ?? 0;
        _trashedCount = (res['trashed_count'] as num?)?.toInt() ?? 0;
        _roleSummary = res['role_summary'] as List<dynamic>? ?? [];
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
    _searchCtrl.clear();
    setState(() {
      _section = section;
      _statusFilter = '';
      _searchQuery = '';
      _items = [];
      _counts = {};
    });
    _loadCurrentSection();
  }

  Future<void> _logout() async {
    final confirmed = await showAzraConfirmDialog(
      context: context,
      title: 'Konfirmasi Keluar Akun',
      message: 'Apakah Anda yakin ingin keluar dari Dashboard DokterAzra?',
      confirmText: 'Ya, Keluar',
      cancelText: 'Batal',
      isDanger: true,
    );
    if (!confirmed || !mounted) return;
    try {
      await widget.api.post('/auth/logout');
    } catch (_) {}
    await widget.api.clearToken();
    if (mounted) widget.onLogout();
  }

  Future<void> _openNotifications() async {
    await Navigator.of(context).push(
      MaterialPageRoute(builder: (_) => _DashboardNotificationsScreen(api: widget.api)),
    );
    try {
      final sum = await widget.api.get('/dashboard/summary');
      if (mounted) {
        setState(() => _unreadNotifications = (sum['unread_notifications'] as num?)?.toInt() ?? 0);
      }
    } catch (_) {}
  }

  Future<void> _approveLeave(int id) async {
    final confirmed = await showAzraConfirmDialog(
      context: context,
      title: 'Setujui Pengajuan Cuti',
      message: 'Apakah Anda yakin ingin menyetujui pengajuan cuti dokter ini?',
      confirmText: 'Ya, Setujui',
      cancelText: 'Batal',
    );
    if (!confirmed || !mounted) return;
    setState(() => _busyId = id);
    try {
      await widget.api.post('/dashboard/leaves/$id/approve');
      if (mounted) showAzraSnack(context, 'Pengajuan cuti berhasil disetujui.');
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
            decoration: const InputDecoration(labelText: 'Alasan Penolakan (5-500 karakter)'),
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
            child: const Text('Tolak'),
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

  Future<void> _deleteItem(String endpoint, int id, String confirmMsg, String successMsg) async {
    final confirm = await showAzraConfirmDialog(
      context: context,
      title: 'Konfirmasi Hapus',
      message: confirmMsg,
      confirmText: 'Ya, Hapus',
      cancelText: 'Batal',
      isDanger: true,
    );
    if (!confirm || !mounted) return;
    setState(() => _busyId = id);
    try {
      await widget.api.delete('$endpoint/$id');
      if (mounted) showAzraSnack(context, successMsg);
      await _loadCurrentSection();
    } catch (e) {
      if (mounted) showAzraSnack(context, e.toString(), isError: true);
    } finally {
      if (mounted) setState(() => _busyId = null);
    }
  }

  Future<void> _restoreUser(int id) async {
    final confirmed = await showAzraConfirmDialog(
      context: context,
      title: 'Pulihkan Akun User',
      message: 'Apakah Anda yakin ingin memulihkan akun user ini kembali aktif?',
      confirmText: 'Ya, Pulihkan',
      cancelText: 'Batal',
    );
    if (!confirmed || !mounted) return;
    setState(() => _busyId = id);
    try {
      await widget.api.post('/dashboard/users/$id/restore');
      if (mounted) showAzraSnack(context, 'Akun user berhasil dipulihkan.');
      await _loadCurrentSection();
    } catch (e) {
      if (mounted) showAzraSnack(context, e.toString(), isError: true);
    } finally {
      if (mounted) setState(() => _busyId = null);
    }
  }

  String _sectionTitle() {
    switch (_section) {
      case 'leaves':
        return 'Persetujuan Cuti Dokter';
      case 'leave_reports':
        return 'Laporan Cuti Dokter';
      case 'jasmed':
        return 'Manajemen Jasa Medis';
      case 'patients':
        return 'Data Pasien';
      case 'visits':
        return 'Jadwal Visite Pasien';
      case 'users':
        return 'Manajemen User';
      case 'roles':
        return 'Manajemen Role';
      case 'workflows':
        return 'Workflow Approval Cuti';
      default:
        return 'Dashboard Operasional';
    }
  }

  Widget _buildSearchRow({Widget? trailing}) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Row(
        children: [
          Expanded(
            child: TextField(
              controller: _searchCtrl,
              decoration: const InputDecoration(
                prefixIcon: Icon(Icons.search, size: 18),
                hintText: 'Cari nama (min. 2 huruf)...',
                fillColor: Colors.white,
                isDense: true,
              ),
              onChanged: (v) {
                _searchDebounce?.cancel();
                _searchDebounce = Timer(const Duration(milliseconds: 300), () {
                  _searchQuery = v.trim();
                  _loadCurrentSection();
                });
              },
            ),
          ),
          if (trailing != null) ...[
            const SizedBox(width: 8),
            trailing,
          ],
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final u = widget.user;
    return Scaffold(
      backgroundColor: const Color(0xFFF1F5F9),
      appBar: AppBar(
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.transparent,
        bottom: const PreferredSize(
          preferredSize: Size.fromHeight(1),
          child: Divider(height: 1, color: Color(0xFFE2E8F0)),
        ),
        title: Text(
          _sectionTitle(),
          style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: Color(0xFF1E293B)),
          overflow: TextOverflow.ellipsis,
        ),
        actions: [
          IconButton(
            onPressed: _openNotifications,
            icon: Stack(
              clipBehavior: Clip.none,
              children: [
                const Icon(Icons.notifications_outlined),
                if (_unreadNotifications > 0)
                  Positioned(
                    right: -4,
                    top: -4,
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1),
                      decoration: BoxDecoration(color: const Color(0xFFE11D48), borderRadius: BorderRadius.circular(999)),
                      child: Text(
                        _unreadNotifications > 99 ? '99+' : '$_unreadNotifications',
                        style: const TextStyle(color: Colors.white, fontSize: 9.5, fontWeight: FontWeight.w800),
                      ),
                    ),
                  ),
              ],
            ),
          ),
          IconButton(icon: const Icon(Icons.refresh), onPressed: _loadCurrentSection),
        ],
      ),
      drawer: Drawer(
        backgroundColor: AzraColors.dark,
        child: SafeArea(
          child: Column(
            children: [
              Padding(
                padding: const EdgeInsets.all(16),
                child: Row(
                  children: [
                    Container(
                      width: 40,
                      height: 40,
                      padding: const EdgeInsets.all(6),
                      decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(10)),
                      child: Image.asset('assets/images/logo.png'),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text('DokterAzra', style: TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 15)),
                          Text(u.primaryRoleDisplay, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(color: Color(0xFFA7F3D0), fontSize: 11, fontWeight: FontWeight.w600)),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              const Divider(color: Colors.white24, height: 1),
              Expanded(
                child: ListView(
                  padding: const EdgeInsets.symmetric(vertical: 8),
                  children: [
                    _drawerSection('Utama'),
                    _drawerItem('home', Icons.dashboard_outlined, 'Ringkasan'),
                    if (u.hasPermission('leave:view') || u.hasPermission('leave:report')) ...[
                      _drawerSection('Cuti Dokter'),
                      if (u.hasPermission('leave:view')) _drawerItem('leaves', Icons.event_available_outlined, 'Persetujuan Cuti'),
                      if (u.hasPermission('leave:report')) _drawerItem('leave_reports', Icons.summarize_outlined, 'Laporan Cuti Dokter'),
                    ],
                    if (u.hasPermission('jasmed:view') || u.hasPermission('patient:view') || u.hasPermission('visit:view')) ...[
                      _drawerSection('Layanan & Keuangan'),
                      if (u.hasPermission('jasmed:view')) _drawerItem('jasmed', Icons.payments_outlined, 'Manajemen Jasmed'),
                      if (u.hasPermission('patient:view')) _drawerItem('patients', Icons.personal_injury_outlined, 'Data Pasien'),
                      if (u.hasPermission('visit:view')) _drawerItem('visits', Icons.calendar_month_outlined, 'Jadwal Visite'),
                    ],
                    if (u.hasPermission('user:view') || u.hasPermission('role:view') || u.hasPermission('workflow:view')) ...[
                      _drawerSection('Administrasi & RBAC'),
                      if (u.hasPermission('user:view')) _drawerItem('users', Icons.manage_accounts_outlined, 'Manajemen User'),
                      if (u.hasPermission('role:view')) _drawerItem('roles', Icons.admin_panel_settings_outlined, 'Manajemen Role'),
                      if (u.hasPermission('workflow:view')) _drawerItem('workflows', Icons.account_tree_outlined, 'Workflow Approval'),
                    ],
                  ],
                ),
              ),
              const Divider(color: Colors.white24, height: 1),
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 10, 16, 4),
                child: Row(
                  children: [
                    CircleAvatar(
                      radius: 16,
                      backgroundColor: Colors.white.withValues(alpha: 0.16),
                      child: Text(
                        u.name.isNotEmpty ? u.name[0].toUpperCase() : 'U',
                        style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 13),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(u.name, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(color: Colors.white, fontSize: 12.5, fontWeight: FontWeight.w700)),
                          Text(u.primaryRoleDisplay, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(color: Color(0xFFA7F3D0), fontSize: 10.5, fontWeight: FontWeight.w600)),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              ListTile(
                leading: const Icon(Icons.logout, color: Color(0xFFFDA4AF)),
                title: const Text('Keluar', style: TextStyle(color: Color(0xFFFDA4AF), fontWeight: FontWeight.w700)),
                onTap: _logout,
              ),
            ],
          ),
        ),
      ),
      body: RefreshIndicator(
        onRefresh: _loadCurrentSection,
        child: _loading
            ? const Center(child: CircularProgressIndicator(color: AzraColors.pine))
            : ListView(
                padding: const EdgeInsets.all(16),
                children: _buildBody(),
              ),
      ),
    );
  }

  Widget _drawerSection(String title) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
      child: Text(
        title.toUpperCase(),
        style: const TextStyle(color: Colors.white54, fontSize: 10.5, fontWeight: FontWeight.w800, letterSpacing: 0.6),
      ),
    );
  }

  Widget _drawerItem(String key, IconData icon, String title) {
    final active = _section == key;
    return ListTile(
      dense: true,
      selected: active,
      selectedTileColor: Colors.white.withValues(alpha: 0.14),
      leading: Icon(icon, color: active ? Colors.white : Colors.white70, size: 20),
      title: Text(title, style: TextStyle(color: active ? Colors.white : Colors.white70, fontWeight: active ? FontWeight.w800 : FontWeight.w600, fontSize: 13)),
      onTap: () => _switchSection(key),
    );
  }

  List<Widget> _buildBody() {
    switch (_section) {
      case 'home':
        return _buildHomeSummary();
      case 'leaves':
        return _buildLeavesSection();
      case 'leave_reports':
        return _buildLeaveReportsSection();
      case 'jasmed':
        return _buildJasmedSection();
      case 'patients':
        return _buildPatientsSection();
      case 'visits':
        return _buildVisitsSection();
      case 'users':
        return _buildUsersSection();
      case 'roles':
        return _buildRolesSection();
      case 'workflows':
        return _buildWorkflowsSection();
      default:
        return [];
    }
  }

  void _openSectionWithFilter(String section, {String status = ''}) {
    _searchCtrl.clear();
    setState(() {
      _section = section;
      _statusFilter = status;
      _searchQuery = '';
      _items = [];
      _counts = {};
    });
    _loadCurrentSection();
  }

  List<Widget> _buildHomeSummary() {
    final leaves = _summary['leaves'] as Map<String, dynamic>?;
    final jasmed = _summary['jasmed'] as Map<String, dynamic>?;
    final recentLeaves = (_summary['recent_leaves'] as List<dynamic>? ?? []);
    final canApproveLeaves = widget.user.hasPermission('leave:approve');
    final isAdmin = widget.user.hasRole('admin');

    final leaveCards = <Widget>[
      if (leaves != null && canApproveLeaves)
        _webKpiCard(
          label: 'Menunggu Persetujuan Anda',
          value: '${leaves['actionable'] ?? 0}',
          pillText: 'Giliran Anda',
          dotColor: const Color(0xFFF59E0B),
          pillBg: const Color(0xFFFFFBEB),
          pillFg: const Color(0xFFB45309),
          onTap: () => _openSectionWithFilter('leaves', status: 'pending'),
        ),
      if (leaves != null) ...[
        _webKpiCard(
          label: 'Cuti Sedang Diproses',
          value: '${leaves['pending'] ?? 0}',
          pillText: 'Proses',
          dotColor: const Color(0xFFFBBF24),
          pillBg: const Color(0xFFFFFBEB),
          pillFg: const Color(0xFFB45309),
          onTap: () => _openSectionWithFilter('leaves', status: 'pending'),
        ),
        _webKpiCard(
          label: 'Cuti Disetujui',
          value: '${leaves['approved'] ?? 0}',
          pillText: 'Disetujui',
          dotColor: const Color(0xFF10B981),
          pillBg: const Color(0xFFECFDF5),
          pillFg: const Color(0xFF047857),
          onTap: () => _openSectionWithFilter('leaves', status: 'disetujui'),
        ),
        _webKpiCard(
          label: 'Cuti Ditolak',
          value: '${leaves['rejected'] ?? 0}',
          pillText: 'Ditolak',
          dotColor: const Color(0xFFF43F5E),
          pillBg: const Color(0xFFFFF1F2),
          pillFg: const Color(0xFFBE123C),
          onTap: () => _openSectionWithFilter('leaves', status: 'ditolak'),
        ),
        _webKpiCard(
          label: 'Cuti Dibatalkan',
          value: '${leaves['cancelled'] ?? 0}',
          pillText: 'Dibatalkan',
          dotColor: const Color(0xFF94A3B8),
          pillBg: const Color(0xFFF1F5F9),
          pillFg: const Color(0xFF475569),
          onTap: () => _openSectionWithFilter('leaves', status: 'dibatalkan'),
        ),
      ],
    ];

    final opCards = <Widget>[
      if (_summary['users_count'] != null)
        _webKpiCard(
          label: 'Akun User',
          value: '${_summary['users_count']}',
          pillText: 'Terdaftar',
          dotColor: AzraColors.pine,
          pillBg: AzraColors.mint,
          pillFg: AzraColors.pine,
          onTap: () => _openSectionWithFilter('users'),
        ),
      if (_summary['doctors_count'] != null)
        _webKpiCard(
          label: 'Dokter Aktif',
          value: '${_summary['doctors_count']}',
          pillText: 'Aktif',
          dotColor: const Color(0xFF10B981),
          pillBg: const Color(0xFFECFDF5),
          pillFg: const Color(0xFF047857),
          onTap: () => _openSectionWithFilter('users', status: 'dokter'),
        ),
      if (_summary['roles_count'] != null)
        _webKpiCard(
          label: 'Role RBAC',
          value: '${_summary['roles_count']}',
          pillText: 'Role',
          dotColor: const Color(0xFF64748B),
          pillBg: const Color(0xFFF1F5F9),
          pillFg: const Color(0xFF475569),
          onTap: () => _openSectionWithFilter('roles'),
        ),
      if (_summary['workflows_count'] != null)
        _webKpiCard(
          label: 'Workflow Approval',
          value: '${_summary['workflows_count']}',
          pillText: 'Alur',
          dotColor: const Color(0xFF6366F1),
          pillBg: const Color(0xFFEEF2FF),
          pillFg: const Color(0xFF4338CA),
          onTap: () => _openSectionWithFilter('workflows'),
        ),
      if (jasmed != null)
        _webKpiCard(
          label: 'Jasmed Proses',
          value: '${jasmed['pending_count'] ?? 0}',
          pillText: 'Verifikasi',
          dotColor: const Color(0xFFF59E0B),
          pillBg: const Color(0xFFFFFBEB),
          pillFg: const Color(0xFFB45309),
          onTap: () => _openSectionWithFilter('jasmed', status: 'pending'),
        ),
      if (_summary['patients_count'] != null)
        _webKpiCard(
          label: 'Master Pasien',
          value: '${_summary['patients_count']}',
          pillText: 'Pasien',
          dotColor: const Color(0xFF0EA5E9),
          pillBg: const Color(0xFFF0F9FF),
          pillFg: const Color(0xFF0369A1),
          onTap: () => _openSectionWithFilter('patients'),
        ),
      if (_summary['visits_today_count'] != null)
        _webKpiCard(
          label: 'Jadwal Visite Hari Ini',
          value: '${_summary['visits_today_count']}',
          pillText: 'Hari Ini',
          dotColor: const Color(0xFF14B8A6),
          pillBg: const Color(0xFFF0FDFA),
          pillFg: const Color(0xFF0F766E),
          onTap: () => _openSectionWithFilter('visits'),
        ),
    ];

    return [
      Row(
        children: [
          if (!_summaryExpanded && leaves != null)
            Expanded(
              child: Wrap(
                spacing: 6,
                runSpacing: 6,
                children: [
                  _inlinePill('Diproses: ${leaves['pending'] ?? 0}', const Color(0xFFFEF3C7), const Color(0xFF92400E)),
                  _inlinePill('Disetujui: ${leaves['approved'] ?? 0}', const Color(0xFFDCFCE7), const Color(0xFF166534)),
                  _inlinePill('Ditolak: ${leaves['rejected'] ?? 0}', const Color(0xFFFFE4E6), const Color(0xFF9F1239)),
                ],
              ),
            )
          else
            const Spacer(),
          OutlinedButton.icon(
            onPressed: () => setState(() => _summaryExpanded = !_summaryExpanded),
            icon: Icon(_summaryExpanded ? Icons.keyboard_arrow_up : Icons.keyboard_arrow_down, size: 16),
            label: Text(_summaryExpanded ? 'Tutup Ringkasan' : 'Tampilkan Ringkasan', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700)),
            style: OutlinedButton.styleFrom(
              foregroundColor: const Color(0xFF475569),
              backgroundColor: Colors.white,
              side: const BorderSide(color: Color(0xFFE2E8F0)),
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
            ),
          ),
        ],
      ),
      if (_summaryExpanded) ...[
        const SizedBox(height: 10),
        if (leaveCards.isNotEmpty) ...[
          _twoColumnGrid(leaveCards),
          const SizedBox(height: 12),
        ],
        if (opCards.isNotEmpty) _twoColumnGrid(opCards),
      ],
      if (!isAdmin && recentLeaves.isNotEmpty) ...[
        const SizedBox(height: 18),
        AzraCard(
          padding: EdgeInsets.zero,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 14, 16, 10),
                child: Row(
                  children: [
                    const Text('Pengajuan Cuti Terbaru', style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800)),
                    const SizedBox(width: 8),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                      decoration: BoxDecoration(color: const Color(0xFFF1F5F9), borderRadius: BorderRadius.circular(6)),
                      child: Text('${recentLeaves.length}', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF475569))),
                    ),
                  ],
                ),
              ),
              const Divider(height: 1),
              ...recentLeaves.map((raw) {
                final l = raw as Map<String, dynamic>;
                return InkWell(
                  onTap: () => showAzraLeaveTimelineSheet(context, l),
                  child: Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                    child: Row(
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(l['doctor_name']?.toString() ?? '-', style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
                              const SizedBox(height: 2),
                              Text('${l['start_date']} – ${l['end_date']} • ${l['duration_days']} hari', style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                            ],
                          ),
                        ),
                        AzraBadge.forStatus(l['status']?.toString() ?? 'pending'),
                      ],
                    ),
                  ),
                );
              }),
            ],
          ),
        ),
      ],
    ];
  }

  Widget _twoColumnGrid(List<Widget> children) {
    final rows = <Widget>[];
    for (int i = 0; i < children.length; i += 2) {
      rows.add(
        Row(
          children: [
            Expanded(child: children[i]),
            const SizedBox(width: 10),
            Expanded(child: i + 1 < children.length ? children[i + 1] : const SizedBox.shrink()),
          ],
        ),
      );
      if (i + 2 < children.length) rows.add(const SizedBox(height: 10));
    }
    return Column(children: rows);
  }

  Widget _inlinePill(String text, Color bg, Color fg) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(999)),
      child: Text(text, style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, color: fg)),
    );
  }

  Widget _webKpiCard({
    required String label,
    required String value,
    required String pillText,
    required Color dotColor,
    required Color pillBg,
    required Color pillFg,
    required VoidCallback onTap,
  }) {
    return AzraCard(
      onTap: onTap,
      padding: const EdgeInsets.all(14),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Color(0xFF64748B)),
                ),
              ),
              const SizedBox(width: 6),
              Container(width: 8, height: 8, decoration: BoxDecoration(color: dotColor, shape: BoxShape.circle)),
            ],
          ),
          const SizedBox(height: 10),
          Row(
            crossAxisAlignment: CrossAxisAlignment.end,
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(value, style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
                decoration: BoxDecoration(color: pillBg, borderRadius: BorderRadius.circular(6)),
                child: Text(pillText, style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, color: pillFg)),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _statCard(String label, String val, Color color) {
    return AzraCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: const TextStyle(fontSize: 11, color: Color(0xFF64748B), fontWeight: FontWeight.w600)),
          const SizedBox(height: 4),
          Text(val, style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: color)),
        ],
      ),
    );
  }

  List<Widget> _buildLeavesSection() {
    return [
      _buildSearchRow(),
      SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: Row(
          children: [
            _filterChip('Semua', '', _counts['all']),
            _filterChip('Menunggu', 'pending', _counts['pending']),
            _filterChip('Disetujui', 'disetujui', _counts['disetujui']),
            _filterChip('Ditolak', 'ditolak', _counts['ditolak']),
            _filterChip('Dibatalkan', 'dibatalkan', _counts['dibatalkan']),
          ],
        ),
      ),
      const SizedBox(height: 12),
      if (_items.isEmpty)
        const AzraCard(child: Center(child: Text('Belum ada data pengajuan cuti.')))
      else
        ..._items.map((raw) {
          final l = raw as Map<String, dynamic>;
          final id = (l['id'] as num).toInt();
          final approvals = (l['approvals'] as List<dynamic>? ?? []);
          return Padding(
            padding: const EdgeInsets.only(bottom: 10),
            child: AzraCard(
              onTap: () => showAzraLeaveTimelineSheet(context, l),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(child: Text(l['doctor_name']?.toString() ?? '-', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13.5))),
                      AzraBadge.forStatus(l['status']?.toString() ?? 'pending'),
                    ],
                  ),
                  const SizedBox(height: 3),
                  Text('${l['start_date']} s/d ${l['end_date']} (${l['duration_days']} hari)', style: const TextStyle(fontSize: 12, color: AzraColors.pine, fontWeight: FontWeight.w600)),
                  Text('Alasan: ${l['custom_leave_reason'] ?? l['leave_reason_category'] ?? '-'}', style: const TextStyle(fontSize: 11.5, color: Color(0xFF475569))),
                  if (approvals.isNotEmpty) ...[
                    const SizedBox(height: 8),
                    Wrap(
                      spacing: 6,
                      runSpacing: 6,
                      children: approvals.where((a) {
                        final rName = (a as Map<String, dynamic>)['role_name']?.toString() ?? '';
                        if (_isManager && rName == 'Direktur') return false;
                        if (_isDirektur && rName == 'Manajer' && a['status'] == 'pending') return false;
                        return true;
                      }).map((a) {
                        final m = a as Map<String, dynamic>;
                        final st = m['status']?.toString() ?? 'pending';
                        final rName = m['role_name']?.toString() ?? '-';
                        final txt = st == 'approved' ? '$rName: Disetujui' : (st == 'rejected' ? '$rName: Ditolak' : '$rName: Proses');
                        return AzraBadge(
                          text: txt,
                          background: st == 'approved' ? const Color(0xFFDCFCE7) : (st == 'rejected' ? const Color(0xFFFFE4E6) : const Color(0xFFFEF3C7)),
                          foreground: st == 'approved' ? const Color(0xFF166534) : (st == 'rejected' ? const Color(0xFF9F1239) : const Color(0xFF92400E)),
                        );
                      }).toList(),
                    ),
                  ],
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: () => showAzraLeaveTimelineSheet(context, l),
                          icon: const Icon(Icons.timeline, size: 15),
                          label: const Text('Detail', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                        ),
                      ),
                      if (l['status'] == 'disetujui') ...[
                        const SizedBox(width: 8),
                        Expanded(
                          child: OutlinedButton.icon(
                            onPressed: () => widget.api.openExternalUrl('${widget.api.webRootUrl}/dashboard/cuti/$id/pdf'),
                            icon: const Icon(Icons.picture_as_pdf_outlined, size: 15),
                            label: const Text('PDF', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                          ),
                        ),
                      ],
                    ],
                  ),
                  if (l['can_approve'] == true) ...[
                    const SizedBox(height: 8),
                    Row(
                      children: [
                        Expanded(
                          child: AzraLoadingButton(
                            label: 'Setujui',
                            loading: _busyId == id,
                            onPressed: () => _approveLeave(id),
                          ),
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: AzraLoadingButton(
                            label: 'Tolak',
                            loading: _busyId == id,
                            backgroundColor: const Color(0xFFE11D48),
                            onPressed: () => _rejectLeave(id),
                          ),
                        ),
                      ],
                    ),
                  ],
                  if (l['can_delete'] == true) ...[
                    const SizedBox(height: 6),
                    Align(
                      alignment: Alignment.centerRight,
                      child: TextButton.icon(
                        onPressed: _busyId == id ? null : () => _deleteItem('/dashboard/leaves', id, 'Hapus data cuti ini?', 'Data cuti berhasil dihapus.'),
                        icon: const Icon(Icons.delete_outline, color: Color(0xFFE11D48), size: 16),
                        label: const Text('Hapus Cuti', style: TextStyle(color: Color(0xFFE11D48), fontSize: 12)),
                      ),
                    ),
                  ],
                ],
              ),
            ),
          );
        }),
    ];
  }

  List<Widget> _buildLeaveReportsSection() {
    return [
      Row(
        children: [
          Expanded(child: _statCard('Disetujui', '${_summary['approved_requests'] ?? 0}', const Color(0xFF16A34A))),
          const SizedBox(width: 8),
          Expanded(child: _statCard('Diproses', '${_summary['pending_requests'] ?? 0}', const Color(0xFFD97706))),
        ],
      ),
      const SizedBox(height: 8),
      Row(
        children: [
          Expanded(child: _statCard('Ditolak', '${_summary['rejected_requests'] ?? 0}', const Color(0xFFE11D48))),
          const SizedBox(width: 8),
          Expanded(child: _statCard('Dibatalkan', '${_summary['cancelled_requests'] ?? 0}', const Color(0xFF64748B))),
        ],
      ),
      const SizedBox(height: 12),
      _buildSearchRow(
        trailing: ElevatedButton.icon(
          style: ElevatedButton.styleFrom(backgroundColor: AzraColors.dark, foregroundColor: Colors.white),
          onPressed: () => widget.api.openExternalUrl('${widget.api.webRootUrl}/dashboard/laporan-cuti/pdf?period=$_reportPeriod&status=$_statusFilter&search=$_searchQuery'),
          icon: const Icon(Icons.picture_as_pdf_outlined, size: 17),
          label: const Text('PDF', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
        ),
      ),
      SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: Row(
          children: [
            _filterChip('Semua', '', null),
            _filterChip('Disetujui', 'disetujui', null),
            _filterChip('Diproses', 'pending', null),
            _filterChip('Ditolak', 'ditolak', null),
            _filterChip('Dibatalkan', 'dibatalkan', null),
          ],
        ),
      ),
      const SizedBox(height: 12),
      if (_items.isEmpty)
        const AzraCard(child: Center(child: Text('Tidak ada data laporan cuti.')))
      else
        ..._items.map((raw) {
          final l = raw as Map<String, dynamic>;
          return Padding(
            padding: const EdgeInsets.only(bottom: 8),
            child: AzraCard(
              child: Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(l['doctor_name']?.toString() ?? '-', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13)),
                        Text('${l['start_date']} s/d ${l['end_date']} (${l['duration_days']} hari)', style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B))),
                      ],
                    ),
                  ),
                  AzraBadge.forStatus(l['status']?.toString() ?? 'pending'),
                ],
              ),
            ),
          );
        }),
    ];
  }

  List<Widget> _buildJasmedSection() {
    final canCreate = widget.user.hasPermission('jasmed:create');
    final canVerify = widget.user.hasPermission('jasmed:verify');
    final canDisburse = widget.user.hasPermission('jasmed:disburse');
    final canDelete = widget.user.hasPermission('jasmed:delete');

    return [
      Row(
        children: [
          Expanded(child: _statCard('Pending', 'Rp ${_fmtRupiah(_amounts['pending'])}', const Color(0xFFD97706))),
          const SizedBox(width: 8),
          Expanded(child: _statCard('Dicairkan', 'Rp ${_fmtRupiah(_amounts['cair'])}', const Color(0xFF16A34A))),
        ],
      ),
      const SizedBox(height: 12),
      _buildSearchRow(
        trailing: canCreate
            ? ElevatedButton.icon(
                style: ElevatedButton.styleFrom(backgroundColor: AzraColors.pine, foregroundColor: Colors.white),
                onPressed: () async {
                  if (await showJasmedFormSheet(context, widget.api)) {
                    _loadCurrentSection();
                  }
                },
                icon: const Icon(Icons.add, size: 17),
                label: const Text('Tambah', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
              )
            : null,
      ),
      SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: Row(
          children: [
            _filterChip('Semua', '', _counts['all']),
            _filterChip('Pending', 'pending', _counts['pending']),
            _filterChip('Terverifikasi', 'terverifikasi', _counts['terverifikasi']),
            _filterChip('Cair', 'cair', _counts['cair']),
          ],
        ),
      ),
      const SizedBox(height: 12),
      ..._items.map((raw) {
        final j = raw as Map<String, dynamic>;
        final id = (j['id'] as num).toInt();
        final status = j['status']?.toString() ?? 'pending';
        return Padding(
          padding: const EdgeInsets.only(bottom: 10),
          child: AzraCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(child: Text(j['doctor_name']?.toString() ?? '-', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13))),
                    AzraBadge.forStatus(status),
                  ],
                ),
                const SizedBox(height: 4),
                Text('${j['service_type']} • ${j['patient_label']}', style: const TextStyle(fontSize: 12)),
                const SizedBox(height: 4),
                Text('Rp ${_fmtRupiah(j['amount'])} • ${j['service_date'] ?? '-'}', style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: AzraColors.pine)),
                const SizedBox(height: 8),
                Row(
                  children: [
                    if (status == 'pending' && canVerify)
                      Expanded(
                        child: AzraLoadingButton(
                          label: 'Verifikasi',
                          loading: _busyId == id,
                          onPressed: () async {
                            setState(() => _busyId = id);
                            try {
                              await widget.api.patch('/dashboard/jasmed/$id/verify');
                              if (mounted) showAzraSnack(context, 'Jasmed diverifikasi.');
                              await _loadCurrentSection();
                            } finally {
                              if (mounted) setState(() => _busyId = null);
                            }
                          },
                        ),
                      ),
                    if (status == 'terverifikasi' && canDisburse)
                      Expanded(
                        child: AzraLoadingButton(
                          label: 'Cairkan',
                          loading: _busyId == id,
                          backgroundColor: const Color(0xFF16A34A),
                          onPressed: () async {
                            setState(() => _busyId = id);
                            try {
                              await widget.api.patch('/dashboard/jasmed/$id/disburse');
                              if (mounted) showAzraSnack(context, 'Jasmed dicairkan.');
                              await _loadCurrentSection();
                            } finally {
                              if (mounted) setState(() => _busyId = null);
                            }
                          },
                        ),
                      ),
                    if (canDelete) ...[
                      const SizedBox(width: 8),
                      IconButton(
                        icon: const Icon(Icons.delete_outline, color: Color(0xFFE11D48)),
                        onPressed: () => _deleteItem('/dashboard/jasmed', id, 'Hapus tagihan jasmed ini?', 'Tagihan jasmed dihapus.'),
                      ),
                    ],
                  ],
                ),
              ],
            ),
          ),
        );
      }),
    ];
  }

  List<Widget> _buildPatientsSection() {
    final canCreate = widget.user.hasPermission('patient:create');
    final canEdit = widget.user.hasPermission('patient:edit');
    final canDelete = widget.user.hasPermission('patient:delete');

    return [
      _buildSearchRow(
        trailing: canCreate
            ? ElevatedButton.icon(
                style: ElevatedButton.styleFrom(backgroundColor: AzraColors.pine, foregroundColor: Colors.white),
                onPressed: () async {
                  if (await showPatientFormSheet(context, widget.api)) _loadCurrentSection();
                },
                icon: const Icon(Icons.add, size: 17),
                label: const Text('Tambah', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
              )
            : null,
      ),
      ..._items.map((raw) {
        final p = raw as Map<String, dynamic>;
        final id = (p['id'] as num).toInt();
        return Padding(
          padding: const EdgeInsets.only(bottom: 8),
          child: AzraCard(
            child: Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(p['full_name']?.toString() ?? '-', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13)),
                      Text('${p['medical_record_no'] ?? '-'} • ${p['care_type']} • ${p['location_label'] ?? '-'}', style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B))),
                    ],
                  ),
                ),
                if (canEdit)
                  IconButton(
                    icon: const Icon(Icons.edit_outlined, color: AzraColors.pine, size: 20),
                    onPressed: () async {
                      if (await showPatientFormSheet(context, widget.api, existing: p)) _loadCurrentSection();
                    },
                  ),
                if (canDelete)
                  IconButton(
                    icon: const Icon(Icons.delete_outline, color: Color(0xFFE11D48), size: 20),
                    onPressed: () => _deleteItem('/dashboard/patients', id, 'Hapus data pasien ${p['full_name']}?', 'Data pasien dihapus.'),
                  ),
              ],
            ),
          ),
        );
      }),
    ];
  }

  List<Widget> _buildVisitsSection() {
    final canCreate = widget.user.hasPermission('visit:create');
    final canEdit = widget.user.hasPermission('visit:edit');
    final canDelete = widget.user.hasPermission('visit:delete');

    return [
      _buildSearchRow(
        trailing: canCreate
            ? ElevatedButton.icon(
                style: ElevatedButton.styleFrom(backgroundColor: AzraColors.pine, foregroundColor: Colors.white),
                onPressed: () async {
                  if (await showVisitFormSheet(context, widget.api)) _loadCurrentSection();
                },
                icon: const Icon(Icons.add, size: 17),
                label: const Text('Tambah', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
              )
            : null,
      ),
      SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: Row(
          children: [
            _filterChip('Semua', '', _counts['all']),
            _filterChip('Belum Visite', 'belum_visit', _counts['belum_visit']),
            _filterChip('Sudah Visite', 'sudah_visit', _counts['sudah_visit']),
          ],
        ),
      ),
      const SizedBox(height: 12),
      ..._items.map((raw) {
        final v = raw as Map<String, dynamic>;
        final id = (v['id'] as num).toInt();
        final st = v['visit_status']?.toString() ?? 'belum_visit';
        final nextSt = st == 'sudah_visit' ? 'belum_visit' : 'sudah_visit';
        return Padding(
          padding: const EdgeInsets.only(bottom: 8),
          child: AzraCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(child: Text(v['patient_name']?.toString() ?? '-', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13))),
                    AzraBadge.forStatus(st),
                  ],
                ),
                const SizedBox(height: 4),
                Text('Dokter: ${v['doctor_name'] ?? '-'}', style: const TextStyle(fontSize: 12)),
                Text('Jadwal: ${v['visit_date'] ?? '-'} (${v['scheduled_time'] ?? '-'})', style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                if (canEdit || canDelete) ...[
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      if (canEdit)
                        Expanded(
                          child: OutlinedButton(
                            onPressed: () async {
                              await widget.api.patch('/dashboard/visits/$id/status', body: {'visit_status': nextSt});
                              if (mounted) showAzraSnack(context, 'Status visite diperbarui.');
                              await _loadCurrentSection();
                            },
                            child: Text(st == 'sudah_visit' ? 'Tandai Belum Visite' : 'Tandai Sudah Visite', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                          ),
                        ),
                      if (canDelete) ...[
                        const SizedBox(width: 8),
                        IconButton(
                          icon: const Icon(Icons.delete_outline, color: Color(0xFFE11D48)),
                          onPressed: () => _deleteItem('/dashboard/visits', id, 'Hapus jadwal visite ini?', 'Jadwal visite dihapus.'),
                        ),
                      ],
                    ],
                  ),
                ],
              ],
            ),
          ),
        );
      }),
    ];
  }

  List<Widget> _buildUsersSection() {
    final canCreate = widget.user.hasPermission('user:create');
    final canEdit = widget.user.hasPermission('user:edit');
    final canDelete = widget.user.hasPermission('user:delete');
    final canRestore = widget.user.hasPermission('user:restore');

    final orderedSlugs = ['admin', 'direktur', 'manajer', 'dokter', 'ketua_ksm'];
    final sortedRoles = [..._roleSummary]..sort((a, b) {
      final ia = orderedSlugs.indexOf((a as Map<String, dynamic>)['name']?.toString() ?? '');
      final ib = orderedSlugs.indexOf((b as Map<String, dynamic>)['name']?.toString() ?? '');
      return (ia == -1 ? 99 : ia).compareTo(ib == -1 ? 99 : ib);
    });

    return [
      if (sortedRoles.isNotEmpty) ...[
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          child: Row(
            children: sortedRoles.map((r) {
              final m = r as Map<String, dynamic>;
              return Padding(
                padding: const EdgeInsets.only(right: 8),
                child: AzraCard(
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(m['display_name']?.toString() ?? '-', style: const TextStyle(fontSize: 11, color: Color(0xFF64748B), fontWeight: FontWeight.w600)),
                      Text('${m['users_count'] ?? 0}', style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: AzraColors.pine)),
                    ],
                  ),
                ),
              );
            }).toList(),
          ),
        ),
        const SizedBox(height: 12),
      ],
      _buildSearchRow(
        trailing: canCreate
            ? ElevatedButton.icon(
                style: ElevatedButton.styleFrom(backgroundColor: AzraColors.pine, foregroundColor: Colors.white),
                onPressed: () async {
                  final rolesRes = await widget.api.get('/dashboard/roles');
                  if (!mounted) return;
                  if (await showUserFormSheet(context, widget.api, roles: rolesRes['data'] as List<dynamic>? ?? [])) {
                    _loadCurrentSection();
                  }
                },
                icon: const Icon(Icons.person_add_alt_1, size: 17),
                label: const Text('Tambah User', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
              )
            : null,
      ),
      SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: Row(
          children: [
            _filterChip('Semua', '', _totalUsers),
            ...sortedRoles.map((r) {
              final m = r as Map<String, dynamic>;
              return _filterChip(m['display_name']?.toString() ?? '-', m['name']?.toString() ?? '', (m['users_count'] as num?)?.toInt());
            }),
            _filterChip('Dihapus', 'trashed', _trashedCount),
          ],
        ),
      ),
      const SizedBox(height: 12),
      ..._items.map((raw) {
        final u = raw as Map<String, dynamic>;
        final id = (u['id'] as num).toInt();
        final isTrashed = u['deleted_at'] != null;
        return Padding(
          padding: const EdgeInsets.only(bottom: 8),
          child: AzraCard(
            child: Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(u['name']?.toString() ?? '-', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13)),
                      Text('${u['username']} • ${(u['roles'] as List<dynamic>? ?? []).join(', ')}', style: const TextStyle(fontSize: 11.5, color: AzraColors.pine, fontWeight: FontWeight.w600)),
                      if (u['ksm_name'] != null)
                        Text('${u['ksm_name']}${u['is_ksm_chair'] == true ? ' (Ketua KSM)' : ''}', style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                    ],
                  ),
                ),
                if (isTrashed && canRestore)
                  TextButton.icon(
                    onPressed: _busyId == id ? null : () => _restoreUser(id),
                    icon: const Icon(Icons.restore, size: 18, color: AzraColors.pine),
                    label: const Text('Pulihkan', style: TextStyle(color: AzraColors.pine, fontWeight: FontWeight.w700)),
                  )
                else if (!isTrashed) ...[
                  if (canEdit)
                    IconButton(
                      icon: const Icon(Icons.edit_outlined, color: AzraColors.pine, size: 20),
                      onPressed: () async {
                        final rolesRes = await widget.api.get('/dashboard/roles');
                        if (!mounted) return;
                        if (await showUserFormSheet(context, widget.api, roles: rolesRes['data'] as List<dynamic>? ?? [], existing: u)) {
                          _loadCurrentSection();
                        }
                      },
                    ),
                  if (canDelete && id != widget.user.id)
                    IconButton(
                      icon: const Icon(Icons.delete_outline, color: Color(0xFFE11D48), size: 20),
                      onPressed: () => _deleteItem('/dashboard/users', id, 'Hapus akun user ${u['name']}?', 'Akun user berhasil dihapus.'),
                    ),
                ],
              ],
            ),
          ),
        );
      }),
    ];
  }

  List<Widget> _buildRolesSection() {
    final canCreate = widget.user.hasPermission('role:create');
    final canEdit = widget.user.hasPermission('role:edit');
    final canDelete = widget.user.hasPermission('role:delete');

    return [
      if (canCreate)
        Padding(
          padding: const EdgeInsets.only(bottom: 12),
          child: AzraLoadingButton(
            label: 'Tambah Role Baru',
            loading: false,
            icon: Icons.add,
            onPressed: () async {
              final permsRes = await widget.api.get('/dashboard/permissions');
              if (!mounted) return;
              if (await showRoleFormSheet(context, widget.api, permissions: permsRes['data'] as List<dynamic>? ?? [])) {
                _loadCurrentSection();
              }
            },
          ),
        ),
      ..._items.map((raw) {
        final r = raw as Map<String, dynamic>;
        final id = (r['id'] as num).toInt();
        final isSystem = r['is_system'] == true;
        return Padding(
          padding: const EdgeInsets.only(bottom: 8),
          child: AzraCard(
            child: Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(r['display_name']?.toString() ?? '-', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13.5)),
                      Text('User: ${r['users_count']} • Permission: ${r['permissions_count']}', style: const TextStyle(fontSize: 11.5, color: AzraColors.pine, fontWeight: FontWeight.w600)),
                    ],
                  ),
                ),
                if (canEdit)
                  IconButton(
                    icon: const Icon(Icons.edit_outlined, color: AzraColors.pine),
                    onPressed: () async {
                      final permsRes = await widget.api.get('/dashboard/permissions');
                      if (!mounted) return;
                      if (await showRoleFormSheet(context, widget.api, permissions: permsRes['data'] as List<dynamic>? ?? [], existing: r)) {
                        _loadCurrentSection();
                      }
                    },
                  ),
                if (canDelete && !isSystem)
                  IconButton(
                    icon: const Icon(Icons.delete_outline, color: Color(0xFFE11D48)),
                    onPressed: () => _deleteItem('/dashboard/roles', id, 'Hapus role ${r['display_name']}?', 'Role berhasil dihapus.'),
                  ),
              ],
            ),
          ),
        );
      }),
    ];
  }

  List<Widget> _buildWorkflowsSection() {
    final canCreate = widget.user.hasPermission('workflow:create');
    final canEdit = widget.user.hasPermission('workflow:edit');
    final canDelete = widget.user.hasPermission('workflow:delete');

    return [
      if (canCreate)
        Padding(
          padding: const EdgeInsets.only(bottom: 12),
          child: AzraLoadingButton(
            label: 'Tambah Workflow Baru',
            loading: false,
            icon: Icons.add,
            onPressed: () async {
              final rolesRes = await widget.api.get('/dashboard/roles');
              if (!mounted) return;
              if (await showWorkflowFormSheet(context, widget.api, roles: rolesRes['data'] as List<dynamic>? ?? [])) {
                _loadCurrentSection();
              }
            },
          ),
        ),
      ..._items.map((raw) {
        final w = raw as Map<String, dynamic>;
        final id = (w['id'] as num).toInt();
        final isDefault = w['is_default'] == true;
        final steps = (w['steps'] as List<dynamic>? ?? []).map((s) => '${s['step_order']}. ${s['role'] ?? s['name']}').join(' → ');
        return Padding(
          padding: const EdgeInsets.only(bottom: 10),
          child: AzraCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(child: Text(w['name']?.toString() ?? '-', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13.5))),
                    if (isDefault) const AzraBadge(text: 'Default', background: Color(0xFFDCFCE7), foreground: Color(0xFF166534)),
                    if (canEdit)
                      IconButton(
                        icon: const Icon(Icons.edit_outlined, color: AzraColors.pine, size: 19),
                        onPressed: () async {
                          final rolesRes = await widget.api.get('/dashboard/roles');
                          if (!mounted) return;
                          if (await showWorkflowFormSheet(context, widget.api, roles: rolesRes['data'] as List<dynamic>? ?? [], existing: w)) {
                            _loadCurrentSection();
                          }
                        },
                      ),
                    if (canDelete && !isDefault)
                      IconButton(
                        icon: const Icon(Icons.delete_outline, color: Color(0xFFE11D48), size: 19),
                        onPressed: () => _deleteItem('/dashboard/workflows', id, 'Hapus workflow ${w['name']}?', 'Workflow dihapus.'),
                      ),
                  ],
                ),
                const SizedBox(height: 6),
                Text(steps.isEmpty ? 'Tanpa step' : steps, style: const TextStyle(fontSize: 12, color: AzraColors.pine, fontWeight: FontWeight.w600)),
              ],
            ),
          ),
        );
      }),
    ];
  }

  Widget _filterChip(String label, String val, dynamic count) {
    final active = _statusFilter == val;
    final isTrashed = val == 'trashed';
    final activeColor = isTrashed ? const Color(0xFFE11D48) : AzraColors.dark;
    final displayText = count is num ? '$label (${count.toInt()})' : label;

    return Padding(
      padding: const EdgeInsets.only(right: 6),
      child: InkWell(
        borderRadius: BorderRadius.circular(8),
        onTap: () {
          setState(() => _statusFilter = val);
          _loadCurrentSection();
        },
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
          decoration: BoxDecoration(
            color: active ? activeColor : Colors.white,
            borderRadius: BorderRadius.circular(8),
            border: Border.all(
              color: active
                  ? activeColor
                  : (isTrashed ? const Color(0xFFFECDD3) : const Color(0xFFE2E8F0)),
            ),
          ),
          child: Text(
            displayText,
            style: TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.w700,
              color: active
                  ? Colors.white
                  : (isTrashed ? const Color(0xFFE11D48) : const Color(0xFF475569)),
            ),
          ),
        ),
      ),
    );
  }

  String _fmtRupiah(dynamic val) {
    final n = (val as num?)?.toInt() ?? 0;
    final s = n.toString();
    final buf = StringBuffer();
    for (int i = 0; i < s.length; i++) {
      if (i > 0 && (s.length - i) % 3 == 0) buf.write('.');
      buf.write(s[i]);
    }
    return buf.toString();
  }
}

class _DashboardNotificationsScreen extends StatefulWidget {
  final ApiClient api;
  const _DashboardNotificationsScreen({required this.api});

  @override
  State<_DashboardNotificationsScreen> createState() => _DashboardNotificationsScreenState();
}

class _DashboardNotificationsScreenState extends State<_DashboardNotificationsScreen> {
  bool _loading = true;
  bool _markingAll = false;
  List<dynamic> _items = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final res = await widget.api.get('/dashboard/notifications');
      if (mounted) setState(() => _items = res['data'] as List<dynamic>? ?? []);
    } catch (e) {
      if (mounted) showAzraSnack(context, e.toString(), isError: true);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Notifikasi Dashboard', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
        actions: [
          Padding(
            padding: const EdgeInsets.only(right: 10),
            child: TextButton(
              onPressed: _markingAll
                  ? null
                  : () async {
                      setState(() => _markingAll = true);
                      try {
                        await widget.api.patch('/dashboard/notifications/read-all');
                        await _load();
                      } finally {
                        if (mounted) setState(() => _markingAll = false);
                      }
                    },
              child: Text(_markingAll ? '...' : 'Tandai Semua Dibaca', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12)),
            ),
          ),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator(color: AzraColors.pine))
          : _items.isEmpty
              ? const Center(child: Text('Belum ada notifikasi.'))
              : ListView.separated(
                  padding: const EdgeInsets.all(16),
                  itemCount: _items.length,
                  separatorBuilder: (_, _) => const SizedBox(height: 10),
                  itemBuilder: (_, i) {
                    final n = _items[i] as Map<String, dynamic>;
                    final isRead = n['is_read'] == true;
                    return AzraCard(
                      accentColor: isRead ? null : AzraColors.pine,
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(n['title']?.toString() ?? '-', style: TextStyle(fontWeight: isRead ? FontWeight.w600 : FontWeight.w800, fontSize: 13)),
                          const SizedBox(height: 4),
                          Text(n['body']?.toString() ?? '-', style: const TextStyle(fontSize: 12, color: Color(0xFF475569))),
                          if (!isRead) ...[
                            const SizedBox(height: 8),
                            Align(
                              alignment: Alignment.centerRight,
                              child: OutlinedButton(
                                onPressed: () async {
                                  await widget.api.patch('/dashboard/notifications/${n['id']}/read');
                                  await _load();
                                },
                                child: const Text('Tandai Dibaca', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700)),
                              ),
                            ),
                          ],
                        ],
                      ),
                    );
                  },
                ),
    );
  }
}
