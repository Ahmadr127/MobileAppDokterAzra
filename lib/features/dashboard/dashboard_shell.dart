import 'dart:async';
import 'package:flutter/material.dart';
import '../../core/network/api_client.dart';
import '../../core/storage/local_storage.dart';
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
  String _ksmFilter = '';
  List<String> _ksmOptions = [];
  String _searchQuery = '';
  final String _reportPeriod = 'all';
  int? _busyId;
  Timer? _searchDebounce;
  final _searchCtrl = TextEditingController();
  final Map<String, bool> _sectionSummaryCollapsed = {};

  bool get _isManager => widget.user.hasRole('manajer');
  bool get _isDirektur => widget.user.hasRole('direktur');

  @override
  void initState() {
    super.initState();
    _restoreSummaryPref();
    _loadCurrentSection();
  }

  Future<void> _restoreSummaryPref() async {
    final homeCollapsed = await LocalStorage.getString('azra_home_stats_collapsed');
    final keys = [
      'azra_leaves_stats_collapsed',
      'azra_jasmed_stats_collapsed',
      'azra_pasien_stats_collapsed',
      'azra_jadwal_stats_collapsed',
      'azra_users_stats_collapsed',
      'azra_roles_stats_collapsed',
    ];
    final loaded = <String, bool>{};
    for (final k in keys) {
      loaded[k] = (await LocalStorage.getString(k)) == '1';
    }
    if (mounted) {
      setState(() {
        if (homeCollapsed == '1') _summaryExpanded = false;
        _sectionSummaryCollapsed.addAll(loaded);
      });
    }
  }

  bool _isSectionSummaryExpanded(String key) => !(_sectionSummaryCollapsed[key] ?? false);

  Future<void> _toggleSectionSummary(String key) async {
    final nextCollapsed = !(_sectionSummaryCollapsed[key] ?? false);
    setState(() => _sectionSummaryCollapsed[key] = nextCollapsed);
    await LocalStorage.setString(key, nextCollapsed ? '1' : '0');
  }

  Future<void> _toggleSummaryExpanded() async {
    final next = !_summaryExpanded;
    setState(() => _summaryExpanded = next);
    await LocalStorage.setString('azra_home_stats_collapsed', next ? '0' : '1');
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
          if (_ksmFilter.isNotEmpty) 'ksm': _ksmFilter,
          if (_searchQuery.length >= 2) 'search': _searchQuery,
        });
        _counts = res['counts'] as Map<String, dynamic>? ?? {};
        _ksmOptions = (res['ksm_options'] as List<dynamic>? ?? []).map((e) => e.toString()).toList();
        _items = res['data'] as List<dynamic>? ?? [];
      } else if (_section == 'leave_reports') {
        final res = await widget.api.get('/dashboard/leave-reports', query: {
          'period': _reportPeriod,
          if (_statusFilter.isNotEmpty) 'status': _statusFilter,
          if (_ksmFilter.isNotEmpty) 'ksm': _ksmFilter,
          if (_searchQuery.length >= 2) 'search': _searchQuery,
        });
        _ksmOptions = (res['ksm_options'] as List<dynamic>? ?? []).map((e) => e.toString()).toList();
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
      } else if (_section == 'notifications') {
        final res = await widget.api.get('/dashboard/notifications');
        _items = res['data'] as List<dynamic>? ?? [];
        _unreadNotifications = (res['unread_count'] as num?)?.toInt() ??
            _items.where((n) => (n as Map<String, dynamic>)['is_read'] != true).length;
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
      _ksmFilter = '';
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
    _searchCtrl.clear();
    setState(() {
      _section = 'notifications';
      _statusFilter = '';
      _ksmFilter = '';
      _searchQuery = '';
      _items = [];
      _counts = {};
    });
    await _loadCurrentSection();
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
        return 'Antrean & Persetujuan Cuti Dokter RS Azra';
      case 'leave_reports':
        return 'Laporan Cuti Dokter Per Periode';
      case 'jasmed':
        return 'Verifikasi & Pencairan Real Bill Jasmed RS Azra';
      case 'patients':
        return 'Manajemen Data Master Pasien RS Azra';
      case 'visits':
        return 'Pengaturan Jadwal Visite Pasien RS Azra';
      case 'users':
        return 'Manajemen Akun User & Penetapan Role';
      case 'roles':
        return 'Manajemen Role & Permission Sistem';
      case 'workflows':
        return 'Kelola Workflow Approval';
      case 'notifications':
        return 'Pusat Notifikasi Dashboard';
      default:
        return 'Dashboard Utama Operasional RS Azra';
    }
  }

  @override
  Widget build(BuildContext context) {
    final u = widget.user;
    return Scaffold(
      backgroundColor: const Color(0xFFF1F5F9),
      appBar: AppBar(
        toolbarHeight: 64,
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.transparent,
        iconTheme: const IconThemeData(color: Color(0xFF64748B)),
        bottom: const PreferredSize(
          preferredSize: Size.fromHeight(1),
          child: Divider(height: 1, color: Color(0xFFE2E8F0)),
        ),
        titleSpacing: 4,
        title: Text(
          _sectionTitle(),
          style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: Color(0xFF1E293B)),
          overflow: TextOverflow.ellipsis,
        ),
        actions: [
          Padding(
            padding: const EdgeInsets.only(right: 6),
            child: IconButton(
              onPressed: _openNotifications,
              tooltip: 'Notifikasi',
              icon: Stack(
                clipBehavior: Clip.none,
                children: [
                  const Icon(Icons.notifications_outlined, color: Color(0xFF64748B)),
                  if (_unreadNotifications > 0)
                    Positioned(
                      right: -5,
                      top: -5,
                      child: Container(
                        constraints: const BoxConstraints(minWidth: 18, minHeight: 18),
                        padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 1),
                        decoration: BoxDecoration(
                          color: const Color(0xFFF43F5E),
                          borderRadius: BorderRadius.circular(999),
                        ),
                        alignment: Alignment.center,
                        child: Text(
                          _unreadNotifications > 99 ? '99+' : '$_unreadNotifications',
                          style: const TextStyle(color: Colors.white, fontSize: 9.5, fontWeight: FontWeight.w800),
                        ),
                      ),
                    ),
                ],
              ),
            ),
          ),
        ],
      ),
      drawer: Drawer(
        backgroundColor: AzraColors.dark,
        child: SafeArea(
          child: Column(
            children: [
              Container(
                height: 64,
                padding: const EdgeInsets.symmetric(horizontal: 16),
                decoration: BoxDecoration(
                  border: Border(bottom: BorderSide(color: Colors.white.withValues(alpha: 0.10))),
                ),
                child: Row(
                  children: [
                    Container(
                      width: 36,
                      height: 36,
                      padding: const EdgeInsets.all(3),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Image.asset('assets/images/logo.png'),
                    ),
                    const SizedBox(width: 12),
                    const Expanded(
                      child: Column(
                        mainAxisAlignment: MainAxisAlignment.center,
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'RS AZRA BOGOR',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 13.5, letterSpacing: 0.4),
                          ),
                          Text(
                            'Portal Operasional & Persetujuan',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(color: Color(0xFF6EE7B7), fontSize: 10, fontWeight: FontWeight.w500),
                          ),
                        ],
                      ),
                    ),
                    IconButton(
                      onPressed: () => Navigator.pop(context),
                      tooltip: 'Tutup Menu',
                      icon: const Icon(Icons.close, color: Color(0xFFCBD5E1), size: 20),
                    ),
                  ],
                ),
              ),
              Expanded(
                child: ListView(
                  padding: const EdgeInsets.all(12),
                  children: [
                    _drawerItem('home', Icons.home_outlined, 'Dashboard'),
                    if (u.hasPermission('leave:view') || u.hasPermission('leave:report')) ...[
                      _drawerSection('Manajemen Cuti'),
                      if (u.hasPermission('leave:view')) _drawerItem('leaves', Icons.check_circle_outline, 'Persetujuan Cuti Dokter'),
                      if (u.hasPermission('leave:report')) _drawerItem('leave_reports', Icons.assessment_outlined, 'Laporan Cuti Dokter'),
                    ],
                    if (u.hasPermission('patient:view') || u.hasPermission('visit:view')) ...[
                      _drawerSection('Pelayanan Pasien'),
                      if (u.hasPermission('patient:view')) _drawerItem('patients', Icons.person_outline, 'Data Pasien'),
                      if (u.hasPermission('visit:view')) _drawerItem('visits', Icons.calendar_today_outlined, 'Jadwal Pasien'),
                    ],
                    if (u.hasPermission('jasmed:view')) ...[
                      _drawerSection('Jasa Medis'),
                      _drawerItem('jasmed', Icons.monetization_on_outlined, 'Manajemen Jasmed'),
                    ],
                    if (u.hasPermission('user:view') || u.hasPermission('role:view')) ...[
                      _drawerSection('Manajemen Akses'),
                      if (u.hasPermission('user:view')) _drawerItem('users', Icons.group_outlined, 'Manajemen User'),
                      if (u.hasPermission('role:view')) _drawerItem('roles', Icons.verified_user_outlined, 'Manajemen Role'),
                    ],
                    if (u.hasPermission('workflow:view')) ...[
                      _drawerSection('Pengaturan'),
                      _drawerItem('workflows', Icons.format_list_bulleted, 'Workflow Approval'),
                    ],
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  border: Border(top: BorderSide(color: Colors.white.withValues(alpha: 0.10))),
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            u.name,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.w700),
                          ),
                          const SizedBox(height: 1),
                          Text(
                            u.primaryRoleDisplay.toUpperCase(),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(color: Color(0xFF6EE7B7), fontSize: 10, fontWeight: FontWeight.w600),
                          ),
                        ],
                      ),
                    ),
                    IconButton(
                      onPressed: _logout,
                      tooltip: 'Keluar',
                      icon: const Icon(Icons.logout, color: Color(0xFF94A3B8), size: 20),
                    ),
                  ],
                ),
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
      padding: const EdgeInsets.fromLTRB(12, 14, 12, 4),
      child: Text(
        title.toUpperCase(),
        style: TextStyle(
          color: const Color(0xFF6EE7B7).withValues(alpha: 0.75),
          fontSize: 10,
          fontWeight: FontWeight.w700,
          letterSpacing: 0.7,
        ),
      ),
    );
  }

  Widget _drawerItem(String key, IconData icon, String title) {
    final active = _section == key;
    return Padding(
      padding: const EdgeInsets.only(bottom: 2),
      child: Material(
        color: active ? AzraColors.pine : Colors.transparent,
        borderRadius: BorderRadius.circular(12),
        child: InkWell(
          borderRadius: BorderRadius.circular(12),
          onTap: () => _switchSection(key),
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
            child: Row(
              children: [
                Icon(icon, color: active ? Colors.white : const Color(0xFFCBD5E1), size: 20),
                const SizedBox(width: 12),
                Expanded(
                  child: Text(
                    title,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      color: active ? Colors.white : const Color(0xFFCBD5E1),
                      fontWeight: FontWeight.w600,
                      fontSize: 12.5,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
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
      case 'notifications':
        return _buildNotificationsSection();
      default:
        return [];
    }
  }

  void _openSectionWithFilter(String section, {String status = ''}) {
    _searchCtrl.clear();
    setState(() {
      _section = section;
      _statusFilter = status;
      _ksmFilter = '';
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
          valueColor: ((jasmed['pending_count'] as num?)?.toInt() ?? 0) > 0 ? const Color(0xFFD97706) : const Color(0xFF0F172A),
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

    final hasKpiSection = leaveCards.isNotEmpty || opCards.isNotEmpty;
    final canViewLeaves = widget.user.hasPermission('leave:view');

    return [
      if (hasKpiSection) ...[
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            if (!_summaryExpanded)
              Expanded(
                child: Wrap(
                  spacing: 6,
                  runSpacing: 6,
                  children: [
                    if (leaves != null) ...[
                      if (canApproveLeaves)
                        _inlinePill('Giliran Anda: ${leaves['actionable'] ?? 0}', const Color(0xFFFEF3C7), const Color(0xFF92400E)),
                      _inlinePill('Diproses: ${leaves['pending'] ?? 0}', const Color(0xFFFEF3C7), const Color(0xFF92400E)),
                      _inlinePill('Disetujui: ${leaves['approved'] ?? 0}', const Color(0xFFD1FAE5), const Color(0xFF065F46)),
                      _inlinePill('Ditolak: ${leaves['rejected'] ?? 0}', const Color(0xFFFFE4E6), const Color(0xFF9F1239)),
                      _inlinePill('Dibatalkan: ${leaves['cancelled'] ?? 0}', const Color(0xFFE2E8F0), const Color(0xFF334155)),
                    ],
                    if (_summary['users_count'] != null)
                      _inlinePill('User: ${_summary['users_count']}', AzraColors.mint, AzraColors.pine),
                    if (_summary['doctors_count'] != null)
                      _inlinePill('Dokter: ${_summary['doctors_count']}', const Color(0xFFD1FAE5), const Color(0xFF065F46)),
                    if (_summary['roles_count'] != null)
                      _inlinePill('Role: ${_summary['roles_count']}', const Color(0xFFE2E8F0), const Color(0xFF334155)),
                    if (_summary['workflows_count'] != null)
                      _inlinePill('Workflow: ${_summary['workflows_count']}', const Color(0xFFE2E8F0), const Color(0xFF334155)),
                    if (jasmed != null)
                      _inlinePill('Jasmed Proses: ${jasmed['pending_count'] ?? 0}', const Color(0xFFFEF3C7), const Color(0xFF92400E)),
                    if (_summary['patients_count'] != null)
                      _inlinePill('Pasien: ${_summary['patients_count']}', const Color(0xFFE0F2FE), const Color(0xFF075985)),
                    if (_summary['visits_today_count'] != null)
                      _inlinePill('Visite Hari Ini: ${_summary['visits_today_count']}', const Color(0xFFE0F2FE), const Color(0xFF075985)),
                  ],
                ),
              )
            else
              const Spacer(),
            const SizedBox(width: 8),
            Material(
              color: Colors.white,
              borderRadius: BorderRadius.circular(8),
              child: InkWell(
                borderRadius: BorderRadius.circular(8),
                onTap: _toggleSummaryExpanded,
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(color: const Color(0xFFE2E8F0)),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(
                        _summaryExpanded ? 'Tutup Ringkasan' : 'Tampilkan Ringkasan',
                        style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF475569)),
                      ),
                      const SizedBox(width: 4),
                      Icon(
                        _summaryExpanded ? Icons.keyboard_arrow_up : Icons.keyboard_arrow_down,
                        size: 15,
                        color: const Color(0xFF475569),
                      ),
                    ],
                  ),
                ),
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
      ],
      if (canViewLeaves && !isAdmin) ...[
        const SizedBox(height: 20),
        Container(
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: const Color(0xFFE2E8F0)),
          ),
          clipBehavior: Clip.antiAlias,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                decoration: const BoxDecoration(
                  border: Border(bottom: BorderSide(color: Color(0xFFE2E8F0))),
                ),
                child: Row(
                  children: [
                    const Text(
                      'Pengajuan Cuti Terbaru',
                      style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700, color: Color(0xFF1E293B)),
                    ),
                    const SizedBox(width: 8),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                      decoration: BoxDecoration(
                        color: const Color(0xFFF1F5F9),
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: Text(
                        '${recentLeaves.length}',
                        style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Color(0xFF64748B)),
                      ),
                    ),
                  ],
                ),
              ),
              if (recentLeaves.isEmpty)
                const Padding(
                  padding: EdgeInsets.all(24),
                  child: Center(
                    child: Text(
                      'Belum ada pengajuan cuti dokter.',
                      style: TextStyle(fontSize: 12, color: Color(0xFF94A3B8)),
                    ),
                  ),
                )
              else
                ...List.generate(recentLeaves.length, (idx) {
                  final l = recentLeaves[idx] as Map<String, dynamic>;
                  return Column(
                    children: [
                      if (idx > 0) const Divider(height: 1, color: Color(0xFFF1F5F9)),
                      _buildRecentLeaveMobileItem(l, isAdmin: isAdmin),
                    ],
                  );
                }),
            ],
          ),
        ),
      ],
    ];
  }

  Widget _buildRecentLeaveMobileItem(Map<String, dynamic> l, {required bool isAdmin}) {
    final id = (l['id'] as num).toInt();
    final status = l['status']?.toString() ?? 'pending';
    final approvals = (l['approvals'] as List<dynamic>? ?? []);
    final hideDirekturStep = _isManager && !isAdmin && !_isDirektur;
    final canApprove = l['can_approve'] == true;
    final busy = _busyId == id;

    // Identify first pending step as the active step when status is pending
    int? activeStepOrder;
    if (status == 'pending') {
      for (final rawStep in approvals) {
        final step = rawStep as Map<String, dynamic>;
        if (step['status'] == 'pending') {
          activeStepOrder = (step['step_order'] as num?)?.toInt();
          break;
        }
      }
    }

    return Padding(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      l['doctor_name']?.toString() ?? 'Dokter',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Color(0xFF1E293B)),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      '${_formatShortDateRange(l['start_date']?.toString(), l['end_date']?.toString())} · ${l['duration_days'] ?? 0} hari',
                      style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              InkWell(
                onTap: () => showAzraLeaveTimelineSheet(context, l),
                borderRadius: BorderRadius.circular(6),
                child: const Padding(
                  padding: EdgeInsets.symmetric(horizontal: 4, vertical: 2),
                  child: Text(
                    'Detail →',
                    style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: AzraColors.pine),
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Wrap(
            spacing: 6,
            runSpacing: 6,
            children: [
              if (status == 'dibatalkan')
                _stepPill(
                  'Dibatalkan',
                  bg: const Color(0xFFF1F5F9),
                  fg: const Color(0xFF475569),
                  border: const Color(0xFFE2E8F0),
                )
              else
                ...approvals.where((raw) {
                  final step = raw as Map<String, dynamic>;
                  final stepStatus = step['status']?.toString() ?? '';
                  if (stepStatus == 'skipped') return false;
                  final rName = (step['role_name']?.toString() ?? '').toLowerCase();
                  if (hideDirekturStep && rName == 'direktur') return false;
                  return true;
                }).map((raw) {
                  final step = raw as Map<String, dynamic>;
                  final stepStatus = step['status']?.toString() ?? 'pending';
                  final rName = step['role_name']?.toString() ?? '-';
                  final stepOrder = (step['step_order'] as num?)?.toInt();
                  if (stepStatus == 'approved') {
                    return _stepPill(
                      '$rName: Disetujui',
                      bg: const Color(0xFFECFDF5),
                      fg: const Color(0xFF047857),
                      border: const Color(0xFFA7F3D0),
                    );
                  } else if (stepStatus == 'rejected') {
                    return _stepPill(
                      '$rName: Ditolak',
                      bg: const Color(0xFFFFF1F2),
                      fg: const Color(0xFFBE123C),
                      border: const Color(0xFFFECDD3),
                    );
                  } else if (status == 'pending' && stepOrder != null && stepOrder == activeStepOrder) {
                    return _stepPill(
                      '$rName: Proses',
                      bg: const Color(0xFFFFFBEB),
                      fg: const Color(0xFFB45309),
                      border: const Color(0xFFFDE68A),
                    );
                  } else {
                    return _stepPill(
                      '$rName: -',
                      bg: const Color(0xFFF8FAFC),
                      fg: const Color(0xFF64748B),
                      border: const Color(0xFFE2E8F0),
                    );
                  }
                }),
            ],
          ),
          if (canApprove) ...[
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: ElevatedButton(
                    onPressed: busy ? null : () => _approveLeave(id),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF059669),
                      foregroundColor: Colors.white,
                      elevation: 0,
                      padding: const EdgeInsets.symmetric(vertical: 10),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                    child: busy
                        ? const SizedBox(
                            width: 14,
                            height: 14,
                            child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                          )
                        : const Text('Setuju', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: OutlinedButton(
                    onPressed: busy ? null : () => _rejectLeave(id),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: const Color(0xFFE11D48),
                      side: const BorderSide(color: Color(0xFFFDA4AF)),
                      padding: const EdgeInsets.symmetric(vertical: 10),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                    child: const Text('Tolak', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                  ),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }

  Widget _stepPill(String text, {required Color bg, required Color fg, required Color border}) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2.5),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(4),
        border: Border.all(color: border.withValues(alpha: 0.7)),
      ),
      child: Text(text, style: TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: fg)),
    );
  }

  String _formatShortDateRange(String? startIso, String? endIso) {
    if (startIso == null || endIso == null) return '-';
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    final s = DateTime.tryParse(startIso);
    final e = DateTime.tryParse(endIso);
    if (s == null || e == null) return '$startIso – $endIso';
    final sStr = '${s.day.toString().padLeft(2, '0')} ${months[s.month - 1]}';
    final eStr = '${e.day.toString().padLeft(2, '0')} ${months[e.month - 1]} ${e.year}';
    return '$sStr – $eStr';
  }

  Widget _twoColumnGrid(List<Widget> children) {
    final rows = <Widget>[];
    for (int i = 0; i < children.length; i += 2) {
      rows.add(
        IntrinsicHeight(
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Expanded(child: children[i]),
              const SizedBox(width: 12),
              Expanded(child: i + 1 < children.length ? children[i + 1] : const SizedBox.shrink()),
            ],
          ),
        ),
      );
      if (i + 2 < children.length) rows.add(const SizedBox(height: 12));
    }
    return Column(children: rows);
  }

  Widget _inlinePill(String text, Color bg, Color fg) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(999)),
      child: Text(text, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: fg)),
    );
  }

  Widget _webKpiCard({
    required String label,
    required String value,
    Color valueColor = const Color(0xFF0F172A),
    required String pillText,
    required Color dotColor,
    required Color pillBg,
    required Color pillFg,
    required VoidCallback onTap,
  }) {
    return Material(
      color: Colors.white,
      borderRadius: BorderRadius.circular(12),
      child: InkWell(
        borderRadius: BorderRadius.circular(12),
        onTap: onTap,
        child: Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: const Color(0xFFE2E8F0)),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: Text(
                      label,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Color(0xFF64748B)),
                    ),
                  ),
                  const SizedBox(width: 6),
                  Padding(
                    padding: const EdgeInsets.only(top: 3),
                    child: Container(
                      width: 8,
                      height: 8,
                      decoration: BoxDecoration(color: dotColor, shape: BoxShape.circle),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              Row(
                crossAxisAlignment: CrossAxisAlignment.baseline,
                textBaseline: TextBaseline.alphabetic,
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    value,
                    style: TextStyle(fontSize: 24, fontWeight: FontWeight.w800, color: valueColor),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2.5),
                    decoration: BoxDecoration(color: pillBg, borderRadius: BorderRadius.circular(6)),
                    child: Text(pillText, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: pillFg)),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildSummaryToggleHeader(String prefKey, List<Widget> inlinePills) {
    final expanded = _isSectionSummaryExpanded(prefKey);
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (!expanded && inlinePills.isNotEmpty)
            Expanded(
              child: Wrap(spacing: 6, runSpacing: 6, children: inlinePills),
            )
          else
            const Spacer(),
          const SizedBox(width: 8),
          Material(
            color: Colors.white,
            borderRadius: BorderRadius.circular(8),
            child: InkWell(
              borderRadius: BorderRadius.circular(8),
              onTap: () => _toggleSectionSummary(prefKey),
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(8),
                  border: Border.all(color: const Color(0xFFE2E8F0)),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(
                      expanded ? 'Tutup Ringkasan' : 'Tampilkan Ringkasan',
                      style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF475569)),
                    ),
                    const SizedBox(width: 4),
                    Icon(
                      expanded ? Icons.keyboard_arrow_up : Icons.keyboard_arrow_down,
                      size: 15,
                      color: const Color(0xFF475569),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _webMobileStatCard(String label, String val, Color color, {String? subtitle}) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Text(
                  label.toUpperCase(),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontSize: 10, color: Color(0xFF64748B), fontWeight: FontWeight.w600, letterSpacing: 0.4),
                ),
                if (subtitle != null) ...[
                  const SizedBox(height: 2),
                  Text(subtitle, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 10, color: Color(0xFF94A3B8))),
                ],
              ],
            ),
          ),
          const SizedBox(width: 8),
          Text(val, style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: color)),
        ],
      ),
    );
  }

  Widget _webHorizontalStatCard(String label, String subtitle, String value, Color valueColor) {
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  label.toUpperCase(),
                  style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w600, color: Color(0xFF64748B), letterSpacing: 0.4),
                ),
                const SizedBox(height: 2),
                Text(subtitle, style: const TextStyle(fontSize: 10.5, color: Color(0xFF94A3B8))),
              ],
            ),
          ),
          const SizedBox(width: 12),
          Text(value, style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: valueColor)),
        ],
      ),
    );
  }

  Widget _webTableContainer({
    required String title,
    String? subtitle,
    List<Widget>? filterChips,
    Widget? extraFilter,
    bool showSearch = false,
    String searchHint = 'Cari (min. 2 huruf)...',
    Widget? primaryAction,
    required List<Widget> items,
    required String emptyText,
  }) {
    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      clipBehavior: Clip.antiAlias,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(16),
            decoration: const BoxDecoration(
              color: Color(0xFFF8FAFC),
              border: Border(bottom: BorderSide(color: Color(0xFFE2E8F0))),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(title, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700, color: Color(0xFF1E293B))),
                          if (subtitle != null) ...[
                            const SizedBox(height: 2),
                            Text(subtitle, style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                          ],
                        ],
                      ),
                    ),
                    if (primaryAction != null) ...[
                      const SizedBox(width: 8),
                      primaryAction,
                    ],
                  ],
                ),
                if (filterChips != null && filterChips.isNotEmpty) ...[
                  const SizedBox(height: 10),
                  Wrap(spacing: 6, runSpacing: 6, children: filterChips),
                ],
                if (extraFilter != null) ...[
                  const SizedBox(height: 10),
                  extraFilter,
                ],
                if (showSearch) ...[
                  const SizedBox(height: 10),
                  TextField(
                    controller: _searchCtrl,
                    decoration: InputDecoration(
                      prefixIcon: const Icon(Icons.search, size: 17, color: Color(0xFF94A3B8)),
                      hintText: searchHint,
                      hintStyle: const TextStyle(fontSize: 12, color: Color(0xFF94A3B8)),
                      filled: true,
                      fillColor: Colors.white,
                      isDense: true,
                      contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                      border: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(12),
                        borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                      ),
                      enabledBorder: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(12),
                        borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                      ),
                      suffixIcon: _searchCtrl.text.isNotEmpty
                          ? IconButton(
                              icon: const Icon(Icons.close, size: 16, color: Color(0xFF94A3B8)),
                              onPressed: () {
                                _searchCtrl.clear();
                                _searchQuery = '';
                                _loadCurrentSection();
                              },
                            )
                          : null,
                    ),
                    onChanged: (v) {
                      _searchDebounce?.cancel();
                      _searchDebounce = Timer(const Duration(milliseconds: 300), () {
                        _searchQuery = v.trim();
                        _loadCurrentSection();
                      });
                    },
                  ),
                ],
              ],
            ),
          ),
          if (items.isEmpty)
            Padding(
              padding: const EdgeInsets.all(32),
              child: Center(
                child: Text(emptyText, style: const TextStyle(fontSize: 12, color: Color(0xFF94A3B8))),
              ),
            )
          else
            ...List.generate(items.length, (i) {
              return Column(
                children: [
                  if (i > 0) const Divider(height: 1, color: Color(0xFFF1F5F9)),
                  items[i],
                ],
              );
            }),
        ],
      ),
    );
  }

  Widget _webPrimaryButton(String label, IconData icon, VoidCallback onPressed) {
    return ElevatedButton.icon(
      style: ElevatedButton.styleFrom(
        backgroundColor: AzraColors.pine,
        foregroundColor: Colors.white,
        elevation: 0,
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      ),
      onPressed: onPressed,
      icon: Icon(icon, size: 16),
      label: Text(label, style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700)),
    );
  }

  Widget _webInfoBox(Widget child) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: const Color(0xFFF8FAFC),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFFE2E8F0).withValues(alpha: 0.7)),
      ),
      child: child,
    );
  }

  List<Widget> _buildLeavesSection() {
    const prefKey = 'azra_leaves_stats_collapsed';
    final canApproveLeaves = widget.user.hasPermission('leave:approve');
    final isAdmin = widget.user.hasRole('admin');
    final hideDirekturStep = _isManager && !isAdmin && !_isDirektur;
    final actionableCount = _counts['actionable'] ?? (_summary['leaves'] as Map<String, dynamic>?)?['actionable'] ?? 0;

    final statCards = <Widget>[
      if (canApproveLeaves)
        _webMobileStatCard('Giliran Persetujuan Anda', '$actionableCount', const Color(0xFFD97706)),
      _webMobileStatCard('Cuti Diproses', '${_counts['pending'] ?? 0}', const Color(0xFFD97706)),
      _webMobileStatCard('Cuti Disetujui', '${_counts['disetujui'] ?? 0}', const Color(0xFF059669)),
      _webMobileStatCard('Cuti Ditolak', '${_counts['ditolak'] ?? 0}', const Color(0xFFE11D48)),
      _webMobileStatCard('Cuti Dibatalkan', '${_counts['dibatalkan'] ?? 0}', const Color(0xFF475569)),
    ];

    return [
      _buildSummaryToggleHeader(prefKey, [
        if (canApproveLeaves)
          _inlinePill('Giliran Anda: $actionableCount', const Color(0xFFFEF3C7), const Color(0xFF92400E)),
        _inlinePill('Proses: ${_counts['pending'] ?? 0}', const Color(0xFFFEF3C7), const Color(0xFF92400E)),
        _inlinePill('Disetujui: ${_counts['disetujui'] ?? 0}', const Color(0xFFD1FAE5), const Color(0xFF065F46)),
        _inlinePill('Ditolak: ${_counts['ditolak'] ?? 0}', const Color(0xFFFFE4E6), const Color(0xFF9F1239)),
        _inlinePill('Dibatalkan: ${_counts['dibatalkan'] ?? 0}', const Color(0xFFE2E8F0), const Color(0xFF334155)),
      ]),
      if (_isSectionSummaryExpanded(prefKey)) ...[
        _twoColumnGrid(statCards),
        const SizedBox(height: 16),
      ],
      _webTableContainer(
        title: 'Daftar Pengajuan Cuti Dokter',
        filterChips: [
          _filterChip('Semua', '', _counts['all']),
          _filterChip('Proses', 'pending', _counts['pending']),
          _filterChip('Disetujui', 'disetujui', _counts['disetujui']),
          _filterChip('Ditolak', 'ditolak', _counts['ditolak']),
          _filterChip('Dibatalkan', 'dibatalkan', _counts['dibatalkan']),
        ],
        extraFilter: _ksmOptions.isNotEmpty ? _buildKsmDropdown() : null,
        showSearch: true,
        searchHint: 'Cari nama dokter (min. 2 huruf)...',
        emptyText: 'Tidak ada data cuti dalam antrean.',
        items: _items.map((raw) {
          final l = raw as Map<String, dynamic>;
          final id = (l['id'] as num).toInt();
          final status = l['status']?.toString() ?? 'pending';
          final approvals = (l['approvals'] as List<dynamic>? ?? []);
          final canApprove = l['can_approve'] == true;
          final canDelete = l['can_delete'] == true;
          final busy = _busyId == id;

          int? activeStepOrder;
          if (status == 'pending') {
            for (final rawStep in approvals) {
              final step = rawStep as Map<String, dynamic>;
              if (step['status'] == 'pending') {
                activeStepOrder = (step['step_order'] as num?)?.toInt();
                break;
              }
            }
          }

          return Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(l['doctor_name']?.toString() ?? '-', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5, color: Color(0xFF1E293B))),
                          Text(l['specialty']?.toString() ?? '-', style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                        ],
                      ),
                    ),
                    const SizedBox(width: 8),
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.end,
                      children: [
                        if (status == 'dibatalkan')
                          _stepPill('Dibatalkan', bg: const Color(0xFFE2E8F0), fg: const Color(0xFF334155), border: const Color(0xFFCBD5E1))
                        else
                          ...approvals.where((a) {
                            final st = (a as Map<String, dynamic>)['status']?.toString() ?? '';
                            if (st == 'skipped') return false;
                            final rName = (a['role_name']?.toString() ?? '').toLowerCase();
                            if (hideDirekturStep && rName == 'direktur') return false;
                            return true;
                          }).map((a) {
                            final m = a as Map<String, dynamic>;
                            final st = m['status']?.toString() ?? 'pending';
                            final rName = m['role_name']?.toString() ?? '-';
                            final stepOrder = (m['step_order'] as num?)?.toInt();
                            if (st == 'approved') {
                              return Padding(
                                padding: const EdgeInsets.only(bottom: 3),
                                child: _stepPill('$rName: Disetujui', bg: const Color(0xFFD1FAE5), fg: const Color(0xFF065F46), border: const Color(0xFFA7F3D0)),
                              );
                            } else if (st == 'rejected') {
                              return Padding(
                                padding: const EdgeInsets.only(bottom: 3),
                                child: _stepPill('$rName: Ditolak', bg: const Color(0xFFFFE4E6), fg: const Color(0xFF9F1239), border: const Color(0xFFFECDD3)),
                              );
                            } else if (status == 'pending' && stepOrder != null && stepOrder == activeStepOrder) {
                              return Padding(
                                padding: const EdgeInsets.only(bottom: 3),
                                child: _stepPill('$rName: Proses', bg: const Color(0xFFFEF3C7), fg: const Color(0xFF92400E), border: const Color(0xFFFDE68A)),
                              );
                            } else {
                              return Padding(
                                padding: const EdgeInsets.only(bottom: 3),
                                child: _stepPill('$rName: -', bg: const Color(0xFFF1F5F9), fg: const Color(0xFF64748B), border: const Color(0xFFE2E8F0)),
                              );
                            }
                          }),
                      ],
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                _webInfoBox(
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text('Tanggal & Durasi', style: TextStyle(fontSize: 11, color: Color(0xFF94A3B8))),
                      Row(
                        children: [
                          Text(
                            _formatShortDateRange(l['start_date']?.toString(), l['end_date']?.toString()),
                            style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
                          ),
                          const SizedBox(width: 4),
                          Text('(${l['duration_days']} Hari)', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF059669))),
                        ],
                      ),
                      const SizedBox(height: 8),
                      const Text('Alasan Cuti', style: TextStyle(fontSize: 11, color: Color(0xFF94A3B8))),
                      Text(
                        (l['leave_reason_category']?.toString() ?? '-').toUpperCase(),
                        style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
                      ),
                      if (l['custom_leave_reason'] != null && l['custom_leave_reason'].toString().isNotEmpty)
                        Text(l['custom_leave_reason'].toString(), style: const TextStyle(fontSize: 11, color: Color(0xFF475569))),
                      const SizedBox(height: 8),
                      const Text('Dokter Pengganti', style: TextStyle(fontSize: 11, color: Color(0xFF94A3B8))),
                      Text('Poli: ${l['poli_replacement'] ?? '-'}', style: const TextStyle(fontSize: 11, color: Color(0xFF334155))),
                      Text('IGD: ${l['igd_replacement'] ?? '-'}', style: const TextStyle(fontSize: 11, color: Color(0xFF334155))),
                      Text('Visite: ${l['visite_replacement'] ?? '-'}', style: const TextStyle(fontSize: 11, color: Color(0xFF334155))),
                    ],
                  ),
                ),
                if (status == 'ditolak' && l['reviewer_note'] != null) ...[
                  const SizedBox(height: 8),
                  Text('Catatan penolakan: "${l['reviewer_note']}"', style: const TextStyle(fontSize: 11, color: Color(0xFFE11D48), fontStyle: FontStyle.italic)),
                ] else if (status == 'dibatalkan' && (l['cancel_reason'] != null || l['reviewer_note'] != null)) ...[
                  const SizedBox(height: 8),
                  Text('Alasan pembatalan: "${l['cancel_reason'] ?? l['reviewer_note']}"', style: const TextStyle(fontSize: 11, color: Color(0xFF475569), fontStyle: FontStyle.italic)),
                ],
                const SizedBox(height: 12),
                if (canApprove) ...[
                  Row(
                    children: [
                      Expanded(
                        child: ElevatedButton.icon(
                          onPressed: busy ? null : () => _approveLeave(id),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFF059669),
                            foregroundColor: Colors.white,
                            elevation: 0,
                            padding: const EdgeInsets.symmetric(vertical: 10),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                          ),
                          icon: const Icon(Icons.check, size: 16),
                          label: const Text('Setuju', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: busy ? null : () => _rejectLeave(id),
                          style: OutlinedButton.styleFrom(
                            foregroundColor: const Color(0xFFE11D48),
                            side: const BorderSide(color: Color(0xFFFB7185)),
                            padding: const EdgeInsets.symmetric(vertical: 10),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                          ),
                          icon: const Icon(Icons.close, size: 16),
                          label: const Text('Tolak', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                ],
                Row(
                  children: [
                    Expanded(
                      child: ElevatedButton.icon(
                        onPressed: () => showAzraLeaveTimelineSheet(context, l),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFFF1F5F9),
                          foregroundColor: AzraColors.pine,
                          elevation: 0,
                          padding: const EdgeInsets.symmetric(vertical: 9),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                        icon: const Icon(Icons.visibility_outlined, size: 16),
                        label: const Text('Detail', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                      ),
                    ),
                    if (status == 'disetujui') ...[
                      const SizedBox(width: 8),
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: () => widget.api.openExternalUrl('${widget.api.webRootUrl}/dashboard/cuti/$id/pdf'),
                          style: OutlinedButton.styleFrom(
                            foregroundColor: const Color(0xFF334155),
                            side: const BorderSide(color: Color(0xFFE2E8F0)),
                            padding: const EdgeInsets.symmetric(vertical: 9),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                          ),
                          icon: const Icon(Icons.picture_as_pdf_outlined, size: 16),
                          label: const Text('PDF', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                        ),
                      ),
                    ],
                    if (canDelete) ...[
                      const SizedBox(width: 8),
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: busy ? null : () => _deleteItem('/dashboard/leaves', id, 'Hapus data cuti ini?', 'Data cuti berhasil dihapus.'),
                          style: OutlinedButton.styleFrom(
                            foregroundColor: const Color(0xFFE11D48),
                            side: const BorderSide(color: Color(0xFFFECDD3)),
                            padding: const EdgeInsets.symmetric(vertical: 9),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                          ),
                          icon: const Icon(Icons.delete_outline, size: 16),
                          label: const Text('Hapus', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                        ),
                      ),
                    ],
                  ],
                ),
              ],
            ),
          );
        }).toList(),
      ),
    ];
  }

  List<Widget> _buildLeaveReportsSection() {
    return [
      Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: const Color(0xFFE2E8F0)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text('Status Pengajuan', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF475569))),
            const SizedBox(height: 6),
            Wrap(
              spacing: 6,
              runSpacing: 6,
              children: [
                _filterChip('Semua Status', '', null),
                _filterChip('Disetujui', 'disetujui', null),
                _filterChip('Proses', 'pending', null),
                _filterChip('Ditolak', 'ditolak', null),
                _filterChip('Dibatalkan', 'dibatalkan', null),
              ],
            ),
            const SizedBox(height: 12),
            if (_ksmOptions.isNotEmpty) ...[
              const Text('KSM', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF475569))),
              const SizedBox(height: 6),
              _buildKsmDropdown(),
              const SizedBox(height: 12),
            ],
            const Text('Cari Nama Dokter', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF475569))),
            const SizedBox(height: 6),
            TextField(
              controller: _searchCtrl,
              decoration: InputDecoration(
                prefixIcon: const Icon(Icons.search, size: 17, color: Color(0xFF94A3B8)),
                hintText: 'Ketik nama dokter...',
                hintStyle: const TextStyle(fontSize: 12, color: Color(0xFF94A3B8)),
                filled: true,
                fillColor: const Color(0xFFF8FAFC),
                isDense: true,
                contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                  borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                ),
                enabledBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                  borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                ),
              ),
              onChanged: (v) {
                _searchDebounce?.cancel();
                _searchDebounce = Timer(const Duration(milliseconds: 300), () {
                  _searchQuery = v.trim();
                  _loadCurrentSection();
                });
              },
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: ElevatedButton(
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AzraColors.pine,
                      foregroundColor: Colors.white,
                      elevation: 0,
                      padding: const EdgeInsets.symmetric(vertical: 10),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                    onPressed: _loadCurrentSection,
                    child: const Text('Tampilkan', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: OutlinedButton.icon(
                    style: OutlinedButton.styleFrom(
                      foregroundColor: const Color(0xFF334155),
                      side: const BorderSide(color: Color(0xFFE2E8F0)),
                      padding: const EdgeInsets.symmetric(vertical: 10),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                    onPressed: () => widget.api.openExternalUrl('${widget.api.webRootUrl}/dashboard/laporan-cuti/pdf?period=$_reportPeriod&status=$_statusFilter&ksm=${Uri.encodeComponent(_ksmFilter)}&search=${Uri.encodeComponent(_searchQuery)}'),
                    icon: const Icon(Icons.print_outlined, size: 16),
                    label: const Text('Cetak PDF', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
      const SizedBox(height: 16),
      _twoColumnGrid([
        _webMobileStatCard('Total Pengajuan', '${_summary['total_requests'] ?? _items.length}', AzraColors.pine),
        _webMobileStatCard('Disetujui', '${_summary['approved_requests'] ?? 0}', const Color(0xFF059669)),
        _webMobileStatCard('Total Hari Terpakai', '${_summary['total_approved_days'] ?? 0} Hari', const Color(0xFF0284C7)),
        _webMobileStatCard('Diproses', '${_summary['pending_requests'] ?? 0}', const Color(0xFFD97706)),
        _webMobileStatCard('Ditolak', '${_summary['rejected_requests'] ?? 0}', const Color(0xFFE11D48)),
        _webMobileStatCard('Cuti Dibatalkan', '${_summary['cancelled_requests'] ?? 0}', const Color(0xFF475569)),
      ]),
      const SizedBox(height: 16),
      _webTableContainer(
        title: 'Daftar Detail Pengajuan Cuti',
        subtitle: 'Rincian pengajuan cuti sesuai filter periode.',
        emptyText: 'Tidak ada data cuti pada periode ini.',
        items: _items.map((raw) {
          final l = raw as Map<String, dynamic>;
          return Padding(
            padding: const EdgeInsets.all(16),
            child: Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(l['doctor_name']?.toString() ?? '-', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5, color: Color(0xFF1E293B))),
                      const SizedBox(height: 2),
                      Text(
                        '${_formatShortDateRange(l['start_date']?.toString(), l['end_date']?.toString())} (${l['duration_days']} hari)',
                        style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B)),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 8),
                AzraBadge.forStatus(l['status']?.toString() ?? 'pending'),
              ],
            ),
          );
        }).toList(),
      ),
    ];
  }

  List<Widget> _buildJasmedSection() {
    const prefKey = 'azra_jasmed_stats_collapsed';
    final canCreate = widget.user.hasPermission('jasmed:create');
    final canVerify = widget.user.hasPermission('jasmed:verify');
    final canDisburse = widget.user.hasPermission('jasmed:disburse');
    final canDelete = widget.user.hasPermission('jasmed:delete');

    return [
      _buildSummaryToggleHeader(prefKey, [
        _inlinePill('Proses: Rp ${_fmtRupiah(_amounts['pending'])}', const Color(0xFFFEF3C7), const Color(0xFF92400E)),
        _inlinePill('Verifikasi: Rp ${_fmtRupiah(_amounts['terverifikasi'])}', const Color(0xFFDBEAFE), const Color(0xFF1E40AF)),
        _inlinePill('Cair: Rp ${_fmtRupiah(_amounts['cair'])}', const Color(0xFFD1FAE5), const Color(0xFF065F46)),
      ]),
      if (_isSectionSummaryExpanded(prefKey)) ...[
        _webHorizontalStatCard('Proses Audit Keuangan', 'Status: proses', 'Rp ${_fmtRupiah(_amounts['pending'])}', const Color(0xFFD97706)),
        _webHorizontalStatCard('Verifikasi', 'Status: verifikasi', 'Rp ${_fmtRupiah(_amounts['terverifikasi'])}', const Color(0xFF2563EB)),
        _webHorizontalStatCard('Total Dana Dicairkan', 'Status: cair', 'Rp ${_fmtRupiah(_amounts['cair'])}', const Color(0xFF059669)),
        const SizedBox(height: 6),
      ],
      _webTableContainer(
        title: 'Daftar Tagihan Jasa Medis',
        primaryAction: canCreate
            ? _webPrimaryButton('Tambah Jasmed', Icons.add, () async {
                if (await showJasmedFormSheet(context, widget.api)) {
                  _loadCurrentSection();
                }
              })
            : null,
        filterChips: [
          _filterChip('Semua', '', _counts['all']),
          _filterChip('Proses', 'pending', _counts['pending']),
          _filterChip('Verifikasi', 'terverifikasi', _counts['terverifikasi']),
          _filterChip('Cair', 'cair', _counts['cair']),
        ],
        showSearch: true,
        searchHint: 'Cari nama dokter / pasien...',
        emptyText: 'Belum ada rincian jasa medis.',
        items: _items.map((raw) {
          final j = raw as Map<String, dynamic>;
          final id = (j['id'] as num).toInt();
          final status = j['status']?.toString() ?? 'pending';
          final busy = _busyId == id;
          final badgeBg = status == 'cair'
              ? const Color(0xFFD1FAE5)
              : (status == 'terverifikasi' ? const Color(0xFFDBEAFE) : const Color(0xFFFEF3C7));
          final badgeFg = status == 'cair'
              ? const Color(0xFF065F46)
              : (status == 'terverifikasi' ? const Color(0xFF1E40AF) : const Color(0xFF92400E));
          final statusLabel = status == 'pending' ? 'PROSES' : (status == 'terverifikasi' ? 'VERIFIKASI' : 'CAIR');

          return Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(j['service_type']?.toString() ?? '-', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5, color: Color(0xFF1E293B))),
                          Text(j['doctor_name']?.toString() ?? '-', style: const TextStyle(fontSize: 12, color: Color(0xFF64748B))),
                        ],
                      ),
                    ),
                    const SizedBox(width: 8),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                      decoration: BoxDecoration(color: badgeBg, borderRadius: BorderRadius.circular(8)),
                      child: Text(statusLabel, style: TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: badgeFg)),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                _webInfoBox(
                  Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text('Pasien & Tanggal', style: TextStyle(fontSize: 11, color: Color(0xFF94A3B8))),
                            Text('${j['patient_label'] ?? '-'} • ${j['service_date'] ?? '-'}', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w500, color: Color(0xFF334155))),
                          ],
                        ),
                      ),
                      const SizedBox(width: 8),
                      Column(
                        crossAxisAlignment: CrossAxisAlignment.end,
                        children: [
                          const Text('Nominal', style: TextStyle(fontSize: 11, color: Color(0xFF94A3B8))),
                          Text('Rp ${_fmtRupiah(j['amount'])}', style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: AzraColors.pine)),
                        ],
                      ),
                    ],
                  ),
                ),
                if ((status == 'pending' && canVerify) || (status == 'terverifikasi' && canDisburse) || canDelete) ...[
                  const SizedBox(height: 10),
                  if (status == 'pending' && canVerify)
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton(
                        onPressed: busy
                            ? null
                            : () async {
                                setState(() => _busyId = id);
                                try {
                                  await widget.api.patch('/dashboard/jasmed/$id/verify');
                                  if (mounted) showAzraSnack(context, 'Jasmed diverifikasi.');
                                  await _loadCurrentSection();
                                } finally {
                                  if (mounted) setState(() => _busyId = null);
                                }
                              },
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFF2563EB),
                          foregroundColor: Colors.white,
                          elevation: 0,
                          padding: const EdgeInsets.symmetric(vertical: 10),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                        child: const Text('Verifikasi', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                      ),
                    ),
                  if (status == 'terverifikasi' && canDisburse)
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton(
                        onPressed: busy
                            ? null
                            : () async {
                                setState(() => _busyId = id);
                                try {
                                  await widget.api.patch('/dashboard/jasmed/$id/disburse');
                                  if (mounted) showAzraSnack(context, 'Jasmed dicairkan.');
                                  await _loadCurrentSection();
                                } finally {
                                  if (mounted) setState(() => _busyId = null);
                                }
                              },
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFF059669),
                          foregroundColor: Colors.white,
                          elevation: 0,
                          padding: const EdgeInsets.symmetric(vertical: 10),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                        child: const Text('Cairkan Dana', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                      ),
                    ),
                  if (canDelete) ...[
                    const SizedBox(height: 8),
                    SizedBox(
                      width: double.infinity,
                      child: OutlinedButton(
                        onPressed: busy ? null : () => _deleteItem('/dashboard/jasmed', id, 'Hapus tagihan jasmed ini?', 'Tagihan jasmed dihapus.'),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: const Color(0xFFE11D48),
                          side: const BorderSide(color: Color(0xFFFECDD3)),
                          padding: const EdgeInsets.symmetric(vertical: 9),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                        child: const Text('Hapus', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                      ),
                    ),
                  ],
                ],
              ],
            ),
          );
        }).toList(),
      ),
    ];
  }

  List<Widget> _buildPatientsSection() {
    const prefKey = 'azra_pasien_stats_collapsed';
    final canCreate = widget.user.hasPermission('patient:create');
    final canEdit = widget.user.hasPermission('patient:edit');
    final canDelete = widget.user.hasPermission('patient:delete');

    final totalPatients = _items.length;
    final inpatientCount = _items.where((e) => (e as Map<String, dynamic>)['care_type']?.toString().toLowerCase().contains('inap') ?? false).length;
    final outpatientCount = totalPatients - inpatientCount;

    return [
      _buildSummaryToggleHeader(prefKey, [
        _inlinePill('Total: $totalPatients', AzraColors.mint, AzraColors.pine),
        _inlinePill('Rawat Inap: $inpatientCount', const Color(0xFFE0F2FE), const Color(0xFF075985)),
        _inlinePill('IGD/Poli: $outpatientCount', const Color(0xFFFEF3C7), const Color(0xFF92400E)),
      ]),
      if (_isSectionSummaryExpanded(prefKey)) ...[
        _webHorizontalStatCard('Total Pasien', 'Seluruh data master pasien', '$totalPatients', AzraColors.pine),
        _webHorizontalStatCard('Rawat Inap', 'Pasien rawat inap', '$inpatientCount', const Color(0xFF0284C7)),
        _webHorizontalStatCard('IGD & Rawat Jalan', 'Pasien IGD dan poli', '$outpatientCount', const Color(0xFFD97706)),
        const SizedBox(height: 6),
      ],
      _webTableContainer(
        title: 'Daftar Pasien Terdaftar',
        subtitle: 'Kelola data pasien untuk kebutuhan penjadwalan visite dokter.',
        primaryAction: canCreate
            ? _webPrimaryButton('Tambah Pasien', Icons.add, () async {
                if (await showPatientFormSheet(context, widget.api)) _loadCurrentSection();
              })
            : null,
        showSearch: true,
        searchHint: 'Cari nama pasien (min. 2 huruf)...',
        emptyText: 'Belum ada data pasien terdaftar.',
        items: _items.map((raw) {
          final p = raw as Map<String, dynamic>;
          final id = (p['id'] as num).toInt();
          return Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(p['full_name']?.toString() ?? '-', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5, color: Color(0xFF1E293B))),
                          Text('${p['medical_record_no'] ?? '-'} • ${p['age_years'] ?? '-'} Tahun', style: const TextStyle(fontSize: 12, color: Color(0xFF64748B))),
                        ],
                      ),
                    ),
                    const SizedBox(width: 8),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                      decoration: BoxDecoration(color: const Color(0xFFF1F5F9), borderRadius: BorderRadius.circular(8)),
                      child: Text(p['care_type']?.toString() ?? '-', style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w600, color: Color(0xFF334155))),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                _webInfoBox(
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      RichText(
                        text: TextSpan(
                          style: const TextStyle(fontSize: 12, color: Color(0xFF334155)),
                          children: [
                            const TextSpan(text: 'Ruangan: ', style: TextStyle(color: Color(0xFF94A3B8))),
                            TextSpan(text: p['location_label']?.toString() ?? '-', style: const TextStyle(fontWeight: FontWeight.w600)),
                          ],
                        ),
                      ),
                      const SizedBox(height: 4),
                      RichText(
                        text: TextSpan(
                          style: const TextStyle(fontSize: 12, color: Color(0xFF475569)),
                          children: [
                            const TextSpan(text: 'Catatan: ', style: TextStyle(color: Color(0xFF94A3B8))),
                            TextSpan(text: (p['clinical_note']?.toString().isNotEmpty ?? false) ? p['clinical_note'].toString() : '-'),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
                if (canEdit || canDelete) ...[
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      if (canEdit)
                        Expanded(
                          child: ElevatedButton(
                            onPressed: () async {
                              if (await showPatientFormSheet(context, widget.api, existing: p)) _loadCurrentSection();
                            },
                            style: ElevatedButton.styleFrom(
                              backgroundColor: const Color(0xFFF1F5F9),
                              foregroundColor: AzraColors.pine,
                              elevation: 0,
                              padding: const EdgeInsets.symmetric(vertical: 9),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                            ),
                            child: const Text('Ubah', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                          ),
                        ),
                      if (canEdit && canDelete) const SizedBox(width: 8),
                      if (canDelete)
                        Expanded(
                          child: OutlinedButton(
                            onPressed: () => _deleteItem('/dashboard/patients', id, 'Hapus data pasien ${p['full_name']}?', 'Data pasien dihapus.'),
                            style: OutlinedButton.styleFrom(
                              foregroundColor: const Color(0xFFE11D48),
                              side: const BorderSide(color: Color(0xFFFECDD3)),
                              padding: const EdgeInsets.symmetric(vertical: 9),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                            ),
                            child: const Text('Hapus', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                          ),
                        ),
                    ],
                  ),
                ],
              ],
            ),
          );
        }).toList(),
      ),
    ];
  }

  List<Widget> _buildVisitsSection() {
    const prefKey = 'azra_jadwal_stats_collapsed';
    final canCreate = widget.user.hasPermission('visit:create');
    final canEdit = widget.user.hasPermission('visit:edit');
    final canDelete = widget.user.hasPermission('visit:delete');

    return [
      _buildSummaryToggleHeader(prefKey, [
        _inlinePill('Total: ${_counts['all'] ?? 0}', AzraColors.mint, AzraColors.pine),
        _inlinePill('Belum: ${_counts['belum_visit'] ?? 0}', const Color(0xFFFEF3C7), const Color(0xFF92400E)),
        _inlinePill('Sudah: ${_counts['sudah_visit'] ?? 0}', const Color(0xFFD1FAE5), const Color(0xFF065F46)),
      ]),
      if (_isSectionSummaryExpanded(prefKey)) ...[
        _webHorizontalStatCard('Total Jadwal Visite', 'Seluruh jadwal terdaftar', '${_counts['all'] ?? 0}', AzraColors.pine),
        _webHorizontalStatCard('Belum Visite', 'Menunggu kunjungan DPJP', '${_counts['belum_visit'] ?? 0}', const Color(0xFFD97706)),
        _webHorizontalStatCard('Sudah Visite', 'Kunjungan telah selesai', '${_counts['sudah_visit'] ?? 0}', const Color(0xFF059669)),
        const SizedBox(height: 6),
      ],
      _webTableContainer(
        title: 'Daftar Jadwal Visite Pasien',
        primaryAction: canCreate
            ? _webPrimaryButton('Tambah Jadwal', Icons.add, () async {
                if (await showVisitFormSheet(context, widget.api)) _loadCurrentSection();
              })
            : null,
        filterChips: [
          _filterChip('Semua', '', _counts['all']),
          _filterChip('Belum Visite', 'belum_visit', _counts['belum_visit']),
          _filterChip('Sudah Visite', 'sudah_visit', _counts['sudah_visit']),
        ],
        showSearch: true,
        searchHint: 'Cari nama pasien / dokter...',
        emptyText: 'Belum ada jadwal visite pasien.',
        items: _items.map((raw) {
          final v = raw as Map<String, dynamic>;
          final id = (v['id'] as num).toInt();
          final st = v['visit_status']?.toString() ?? 'belum_visit';
          final nextSt = st == 'sudah_visit' ? 'belum_visit' : 'sudah_visit';
          final isDone = st == 'sudah_visit';
          return Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(v['patient_name']?.toString() ?? '-', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5, color: Color(0xFF1E293B))),
                          Text('${v['medical_record_no'] ?? '-'} • ${v['location_label'] ?? '-'}', style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                        ],
                      ),
                    ),
                    const SizedBox(width: 8),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                      decoration: BoxDecoration(
                        color: isDone ? const Color(0xFFD1FAE5) : const Color(0xFFFEF3C7),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Text(
                        isDone ? 'SUDAH VISITE' : 'BELUM VISITE',
                        style: TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: isDone ? const Color(0xFF065F46) : const Color(0xFF92400E)),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                _webInfoBox(
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text('Dokter DPJP', style: TextStyle(fontSize: 11, color: Color(0xFF94A3B8))),
                      Text(v['doctor_name']?.toString() ?? '-', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF334155))),
                      const SizedBox(height: 6),
                      const Text('Tanggal & Jam', style: TextStyle(fontSize: 11, color: Color(0xFF94A3B8))),
                      Row(
                        children: [
                          Text(v['visit_date']?.toString() ?? '-', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF1E293B))),
                          if (v['scheduled_time'] != null) ...[
                            const SizedBox(width: 6),
                            Text('${v['scheduled_time']} WIB', style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: AzraColors.pine)),
                          ],
                        ],
                      ),
                    ],
                  ),
                ),
                if (canEdit || canDelete) ...[
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      if (canEdit)
                        Expanded(
                          child: ElevatedButton(
                            onPressed: () async {
                              await widget.api.patch('/dashboard/visits/$id/status', body: {'visit_status': nextSt});
                              if (mounted) showAzraSnack(context, 'Status visite diperbarui.');
                              await _loadCurrentSection();
                            },
                            style: ElevatedButton.styleFrom(
                              backgroundColor: const Color(0xFFF1F5F9),
                              foregroundColor: AzraColors.pine,
                              elevation: 0,
                              padding: const EdgeInsets.symmetric(vertical: 9),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                            ),
                            child: Text(isDone ? 'Tandai Belum Visite' : 'Tandai Sudah Visite', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                          ),
                        ),
                      if (canEdit && canDelete) const SizedBox(width: 8),
                      if (canDelete)
                        Expanded(
                          child: OutlinedButton(
                            onPressed: () => _deleteItem('/dashboard/visits', id, 'Hapus jadwal visite ini?', 'Jadwal visite dihapus.'),
                            style: OutlinedButton.styleFrom(
                              foregroundColor: const Color(0xFFE11D48),
                              side: const BorderSide(color: Color(0xFFFECDD3)),
                              padding: const EdgeInsets.symmetric(vertical: 9),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                            ),
                            child: const Text('Hapus', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                          ),
                        ),
                    ],
                  ),
                ],
              ],
            ),
          );
        }).toList(),
      ),
    ];
  }

  List<Widget> _buildUsersSection() {
    const prefKey = 'azra_users_stats_collapsed';
    final canCreate = widget.user.hasPermission('user:create');
    final canEdit = widget.user.hasPermission('user:edit');
    final canDelete = widget.user.hasPermission('user:delete');
    final canRestore = widget.user.hasPermission('user:restore');

    final orderedSlugs = ['admin', 'direktur', 'manajer', 'dokter', 'doctor', 'ketua_ksm'];
    final sortedRoles = [..._roleSummary]..sort((a, b) {
      final ia = orderedSlugs.indexOf((a as Map<String, dynamic>)['name']?.toString() ?? '');
      final ib = orderedSlugs.indexOf((b as Map<String, dynamic>)['name']?.toString() ?? '');
      return (ia == -1 ? 99 : ia).compareTo(ib == -1 ? 99 : ib);
    });

    return [
      if (sortedRoles.isNotEmpty) ...[
        _buildSummaryToggleHeader(
          prefKey,
          sortedRoles.map((r) {
            final m = r as Map<String, dynamic>;
            return _inlinePill('${m['display_name'] ?? '-'}: ${m['users_count'] ?? 0}', const Color(0xFFE2E8F0), const Color(0xFF334155));
          }).toList(),
        ),
        if (_isSectionSummaryExpanded(prefKey)) ...[
          _twoColumnGrid(
            sortedRoles.map((r) {
              final m = r as Map<String, dynamic>;
              return _webMobileStatCard(
                m['display_name']?.toString() ?? '-',
                '${m['users_count'] ?? 0}',
                const Color(0xFF1E293B),
                subtitle: m['name']?.toString(),
              );
            }).toList(),
          ),
          const SizedBox(height: 16),
        ],
      ],
      _webTableContainer(
        title: 'Daftar Akun User Terdaftar',
        subtitle: 'Kelola akun pengguna dan penetapan role RS Azra.',
        primaryAction: canCreate
            ? _webPrimaryButton('Tambah User', Icons.add, () async {
                final rolesRes = await widget.api.get('/dashboard/roles');
                if (!mounted) return;
                if (await showUserFormSheet(context, widget.api, roles: rolesRes['data'] as List<dynamic>? ?? [])) {
                  _loadCurrentSection();
                }
              })
            : null,
        filterChips: [
          _filterChip('Semua', '', _totalUsers),
          ...sortedRoles.map((r) {
            final m = r as Map<String, dynamic>;
            return _filterChip(m['display_name']?.toString() ?? '-', m['name']?.toString() ?? '', (m['users_count'] as num?)?.toInt());
          }),
          _filterChip('Terhapus', 'trashed', _trashedCount),
        ],
        showSearch: true,
        searchHint: 'Cari nama / username...',
        emptyText: 'Belum ada akun user untuk filter role ini.',
        items: _items.map((raw) {
          final u = raw as Map<String, dynamic>;
          final id = (u['id'] as num).toInt();
          final isTrashed = u['deleted_at'] != null;
          final roles = (u['roles'] as List<dynamic>? ?? []);
          final busy = _busyId == id;

          return Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(u['name']?.toString() ?? '-', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5, color: Color(0xFF1E293B))),
                          Text('${u['username'] ?? '-'} · ${u['email'] ?? '-'}', style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                        ],
                      ),
                    ),
                    if (id == widget.user.id)
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                        decoration: BoxDecoration(color: AzraColors.mint, borderRadius: BorderRadius.circular(999)),
                        child: const Text('Anda', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: AzraColors.pine)),
                      ),
                  ],
                ),
                const SizedBox(height: 8),
                Wrap(
                  spacing: 6,
                  runSpacing: 6,
                  children: roles.isEmpty
                      ? [const Text('Tanpa role', style: TextStyle(fontSize: 11, fontStyle: FontStyle.italic, color: Color(0xFF94A3B8)))]
                      : roles.map((r) {
                          return Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                            decoration: BoxDecoration(color: AzraColors.mint.withValues(alpha: 0.7), borderRadius: BorderRadius.circular(6)),
                            child: Text(r.toString(), style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: AzraColors.pine)),
                          );
                        }).toList(),
                ),
                if (u['ksm_name'] != null) ...[
                  const SizedBox(height: 4),
                  Text('${u['ksm_name']}${u['is_ksm_chair'] == true ? ' (Ketua KSM)' : ''}', style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                ],
                if ((isTrashed && canRestore) || (!isTrashed && (canEdit || (canDelete && id != widget.user.id)))) ...[
                  const SizedBox(height: 10),
                  if (isTrashed && canRestore)
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton(
                        onPressed: busy ? null : () => _restoreUser(id),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFF059669),
                          foregroundColor: Colors.white,
                          elevation: 0,
                          padding: const EdgeInsets.symmetric(vertical: 9),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                        child: const Text('Pulihkan Akun', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                      ),
                    )
                  else
                    Row(
                      children: [
                        if (canEdit)
                          Expanded(
                            child: ElevatedButton(
                              onPressed: () async {
                                final rolesRes = await widget.api.get('/dashboard/roles');
                                if (!mounted) return;
                                if (await showUserFormSheet(context, widget.api, roles: rolesRes['data'] as List<dynamic>? ?? [], existing: u)) {
                                  _loadCurrentSection();
                                }
                              },
                              style: ElevatedButton.styleFrom(
                                backgroundColor: const Color(0xFFF1F5F9),
                                foregroundColor: AzraColors.pine,
                                elevation: 0,
                                padding: const EdgeInsets.symmetric(vertical: 9),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                              ),
                              child: const Text('Ubah', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                            ),
                          ),
                        if (canEdit && canDelete && id != widget.user.id) const SizedBox(width: 8),
                        if (canDelete && id != widget.user.id)
                          Expanded(
                            child: OutlinedButton(
                              onPressed: () => _deleteItem('/dashboard/users', id, 'Hapus akun user ${u['name']}?', 'Akun user berhasil dihapus.'),
                              style: OutlinedButton.styleFrom(
                                foregroundColor: const Color(0xFFE11D48),
                                side: const BorderSide(color: Color(0xFFFECDD3)),
                                padding: const EdgeInsets.symmetric(vertical: 9),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                              ),
                              child: const Text('Hapus', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                            ),
                          ),
                      ],
                    ),
                ],
              ],
            ),
          );
        }).toList(),
      ),
    ];
  }

  List<Widget> _buildRolesSection() {
    const prefKey = 'azra_roles_stats_collapsed';
    final canCreate = widget.user.hasPermission('role:create');
    final canEdit = widget.user.hasPermission('role:edit');
    final canDelete = widget.user.hasPermission('role:delete');

    return [
      _buildSummaryToggleHeader(prefKey, [
        _inlinePill('Total Role: ${_items.length}', AzraColors.mint, AzraColors.pine),
      ]),
      if (_isSectionSummaryExpanded(prefKey)) ...[
        _twoColumnGrid([
          _webMobileStatCard('Total Role Terdaftar', '${_items.length}', AzraColors.pine, subtitle: 'Role sistem & custom'),
          _webMobileStatCard('Permission Sistem', 'RBAC', const Color(0xFF059669), subtitle: 'Hak akses granular'),
        ]),
        const SizedBox(height: 16),
      ],
      _webTableContainer(
        title: 'Daftar Role & Hak Akses',
        subtitle: 'Kelola peran dan izin granular akses fitur RS Azra.',
        primaryAction: canCreate
            ? _webPrimaryButton('Buat Role', Icons.add, () async {
                final permsRes = await widget.api.get('/dashboard/permissions');
                if (!mounted) return;
                if (await showRoleFormSheet(context, widget.api, permissions: permsRes['data'] as List<dynamic>? ?? [])) {
                  _loadCurrentSection();
                }
              })
            : null,
        emptyText: 'Belum ada data role.',
        items: _items.map((raw) {
          final r = raw as Map<String, dynamic>;
          final id = (r['id'] as num).toInt();
          final isSystem = r['is_system'] == true;
          return Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(r['display_name']?.toString() ?? '-', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5, color: Color(0xFF1E293B))),
                          Text('${r['name'] ?? '-'} · ${r['users_count'] ?? 0} user', style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                        ],
                      ),
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2.5),
                      decoration: BoxDecoration(
                        color: isSystem ? AzraColors.mint : const Color(0xFFF1F5F9),
                        borderRadius: BorderRadius.circular(999),
                      ),
                      child: Text(
                        isSystem ? 'SISTEM' : 'CUSTOM',
                        style: TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: isSystem ? AzraColors.pine : const Color(0xFF475569)),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 6),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(color: const Color(0xFFF1F5F9), borderRadius: BorderRadius.circular(6)),
                  child: Text('${r['permissions_count'] ?? 0} permission aktif', style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w600, color: Color(0xFF334155))),
                ),
                if (canEdit || (canDelete && !isSystem)) ...[
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      if (canEdit)
                        Expanded(
                          child: ElevatedButton(
                            onPressed: () async {
                              final permsRes = await widget.api.get('/dashboard/permissions');
                              if (!mounted) return;
                              if (await showRoleFormSheet(context, widget.api, permissions: permsRes['data'] as List<dynamic>? ?? [], existing: r)) {
                                _loadCurrentSection();
                              }
                            },
                            style: ElevatedButton.styleFrom(
                              backgroundColor: const Color(0xFFF1F5F9),
                              foregroundColor: AzraColors.pine,
                              elevation: 0,
                              padding: const EdgeInsets.symmetric(vertical: 9),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                            ),
                            child: const Text('Ubah', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                          ),
                        ),
                      if (canEdit && canDelete && !isSystem) const SizedBox(width: 8),
                      if (canDelete && !isSystem)
                        Expanded(
                          child: OutlinedButton(
                            onPressed: () => _deleteItem('/dashboard/roles', id, 'Hapus role ${r['display_name']}?', 'Role berhasil dihapus.'),
                            style: OutlinedButton.styleFrom(
                              foregroundColor: const Color(0xFFE11D48),
                              side: const BorderSide(color: Color(0xFFFECDD3)),
                              padding: const EdgeInsets.symmetric(vertical: 9),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                            ),
                            child: const Text('Hapus', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                          ),
                        ),
                    ],
                  ),
                ],
              ],
            ),
          );
        }).toList(),
      ),
    ];
  }

  List<Widget> _buildWorkflowsSection() {
    final canCreate = widget.user.hasPermission('workflow:create');
    final canEdit = widget.user.hasPermission('workflow:edit');
    final canDelete = widget.user.hasPermission('workflow:delete');

    return [
      _webTableContainer(
        title: 'Daftar Workflow Approval Cuti',
        subtitle: 'Atur urutan langkah dan role penyetuju cuti dokter secara dinamis.',
        primaryAction: canCreate
            ? _webPrimaryButton('Tambah Workflow', Icons.add, () async {
                final rolesRes = await widget.api.get('/dashboard/roles');
                if (!mounted) return;
                if (await showWorkflowFormSheet(context, widget.api, roles: rolesRes['data'] as List<dynamic>? ?? [])) {
                  _loadCurrentSection();
                }
              })
            : null,
        emptyText: 'Belum ada template workflow approval.',
        items: _items.map((raw) {
          final w = raw as Map<String, dynamic>;
          final id = (w['id'] as num).toInt();
          final isDefault = w['is_default'] == true;
          final isActive = w['is_active'] != false;
          final stepList = (w['steps'] as List<dynamic>? ?? []);
          final steps = stepList.map((s) => '${s['step_order']}. ${s['role'] ?? s['name']}').join(' → ');

          return Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(w['name']?.toString() ?? '-', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5, color: AzraColors.pine)),
                          if (w['description'] != null && w['description'].toString().isNotEmpty)
                            Text(w['description'].toString(), style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B))),
                        ],
                      ),
                    ),
                    if (isDefault)
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2.5),
                        decoration: BoxDecoration(color: const Color(0xFFFEF3C7), borderRadius: BorderRadius.circular(999)),
                        child: const Text('Default', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: Color(0xFF92400E))),
                      ),
                  ],
                ),
                const SizedBox(height: 8),
                Wrap(
                  spacing: 6,
                  runSpacing: 6,
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                      decoration: BoxDecoration(color: const Color(0xFFEFF6FF), borderRadius: BorderRadius.circular(6)),
                      child: Text('${stepList.length} Step', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF1D4ED8))),
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                      decoration: BoxDecoration(
                        color: isActive ? const Color(0xFFECFDF5) : const Color(0xFFF1F5F9),
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: Text(
                        isActive ? 'Aktif' : 'Nonaktif',
                        style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: isActive ? const Color(0xFF047857) : const Color(0xFF64748B)),
                      ),
                    ),
                  ],
                ),
                if (steps.isNotEmpty) ...[
                  const SizedBox(height: 8),
                  Text(steps, style: const TextStyle(fontSize: 11.5, color: Color(0xFF475569), fontWeight: FontWeight.w500)),
                ],
                if (canEdit || (canDelete && !isDefault)) ...[
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      if (canEdit)
                        Expanded(
                          child: ElevatedButton(
                            onPressed: () async {
                              final rolesRes = await widget.api.get('/dashboard/roles');
                              if (!mounted) return;
                              if (await showWorkflowFormSheet(context, widget.api, roles: rolesRes['data'] as List<dynamic>? ?? [], existing: w)) {
                                _loadCurrentSection();
                              }
                            },
                            style: ElevatedButton.styleFrom(
                              backgroundColor: const Color(0xFFFEF3C7),
                              foregroundColor: const Color(0xFFB45309),
                              elevation: 0,
                              padding: const EdgeInsets.symmetric(vertical: 9),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                            ),
                            child: const Text('Edit', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                          ),
                        ),
                      if (canEdit && canDelete && !isDefault) const SizedBox(width: 8),
                      if (canDelete && !isDefault)
                        Expanded(
                          child: OutlinedButton(
                            onPressed: () => _deleteItem('/dashboard/workflows', id, 'Hapus workflow ${w['name']}?', 'Workflow dihapus.'),
                            style: OutlinedButton.styleFrom(
                              foregroundColor: const Color(0xFFE11D48),
                              side: const BorderSide(color: Color(0xFFFECDD3)),
                              padding: const EdgeInsets.symmetric(vertical: 9),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                            ),
                            child: const Text('Hapus', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                          ),
                        ),
                    ],
                  ),
                ],
              ],
            ),
          );
        }).toList(),
      ),
    ];
  }

  Widget _buildKsmDropdown() {
    return DropdownButtonFormField<String>(
      initialValue: _ksmOptions.contains(_ksmFilter) ? _ksmFilter : '',
      isExpanded: true,
      decoration: InputDecoration(
        filled: true,
        fillColor: Colors.white,
        isDense: true,
        contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
        ),
      ),
      style: const TextStyle(fontSize: 12, color: Color(0xFF334155), fontWeight: FontWeight.w600),
      items: [
        const DropdownMenuItem(value: '', child: Text('Semua KSM')),
        ..._ksmOptions.map((ksm) => DropdownMenuItem(value: ksm, child: Text(ksm, overflow: TextOverflow.ellipsis))),
      ],
      onChanged: (v) {
        setState(() => _ksmFilter = v ?? '');
        _loadCurrentSection();
      },
    );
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

  List<Widget> _buildNotificationsSection() {
    final unreadCount = _items.where((n) => (n as Map<String, dynamic>)['is_read'] != true).length;

    return [
      Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: const Color(0xFFE2E8F0)),
        ),
        child: Wrap(
          alignment: WrapAlignment.spaceBetween,
          crossAxisAlignment: WrapCrossAlignment.center,
          spacing: 10,
          runSpacing: 10,
          children: [
            RichText(
              text: TextSpan(
                style: const TextStyle(fontSize: 12, color: Color(0xFF475569)),
                children: [
                  const TextSpan(text: 'Menampilkan '),
                  TextSpan(text: '${_items.length}', style: const TextStyle(fontWeight: FontWeight.w700, color: Color(0xFF1E293B))),
                  const TextSpan(text: ' notifikasi ('),
                  TextSpan(text: '$unreadCount belum dibaca', style: const TextStyle(fontWeight: FontWeight.w700, color: AzraColors.pine)),
                  const TextSpan(text: ').'),
                ],
              ),
            ),
            if (unreadCount > 0)
              ElevatedButton(
                onPressed: () async {
                  await widget.api.patch('/dashboard/notifications/read-all');
                  await _loadCurrentSection();
                },
                style: ElevatedButton.styleFrom(
                  backgroundColor: AzraColors.pine,
                  foregroundColor: Colors.white,
                  elevation: 0,
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 9),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
                child: const Text('Tandai Semua Dibaca', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
              ),
          ],
        ),
      ),
      const SizedBox(height: 16),
      Container(
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: const Color(0xFFE2E8F0)),
        ),
        clipBehavior: Clip.antiAlias,
        child: _items.isEmpty
            ? const Padding(
                padding: EdgeInsets.all(36),
                child: Center(
                  child: Text('Belum ada notifikasi untuk akun Anda.', style: TextStyle(fontSize: 12, color: Color(0xFF94A3B8))),
                ),
              )
            : Column(
                children: List.generate(_items.length, (i) {
                  final n = _items[i] as Map<String, dynamic>;
                  final isRead = n['is_read'] == true;
                  final created = n['created_at']?.toString() ?? '';
                  final timeText = created.length >= 16 ? created.replaceFirst('T', ' ').substring(0, 16) : created;
                  return Column(
                    children: [
                      if (i > 0) const Divider(height: 1, color: Color(0xFFF1F5F9)),
                      Container(
                        width: double.infinity,
                        color: isRead ? Colors.white : AzraColors.mint.withValues(alpha: 0.3),
                        padding: const EdgeInsets.all(16),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2.5),
                                  decoration: BoxDecoration(
                                    color: isRead ? const Color(0xFFF1F5F9) : AzraColors.pine,
                                    borderRadius: BorderRadius.circular(999),
                                  ),
                                  child: Text(
                                    (n['category']?.toString() ?? 'umum').toUpperCase(),
                                    style: TextStyle(
                                      fontSize: 10,
                                      fontWeight: FontWeight.w700,
                                      color: isRead ? const Color(0xFF64748B) : Colors.white,
                                    ),
                                  ),
                                ),
                                if (timeText.isNotEmpty) ...[
                                  const SizedBox(width: 8),
                                  Text(timeText, style: const TextStyle(fontSize: 11, color: Color(0xFF94A3B8))),
                                ],
                              ],
                            ),
                            const SizedBox(height: 6),
                            Text(
                              n['title']?.toString() ?? '-',
                              style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, color: Color(0xFF1E293B)),
                            ),
                            const SizedBox(height: 3),
                            Text(
                              n['body']?.toString() ?? '-',
                              style: const TextStyle(fontSize: 12, color: Color(0xFF475569), height: 1.45),
                            ),
                            if (!isRead) ...[
                              const SizedBox(height: 10),
                              OutlinedButton(
                                onPressed: () async {
                                  await widget.api.patch('/dashboard/notifications/${n['id']}/read');
                                  await _loadCurrentSection();
                                },
                                style: OutlinedButton.styleFrom(
                                  foregroundColor: AzraColors.pine,
                                  side: BorderSide(color: AzraColors.pine.withValues(alpha: 0.4)),
                                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 7),
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                                ),
                                child: const Text('Tandai Dibaca', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700)),
                              ),
                            ],
                          ],
                        ),
                      ),
                    ],
                  );
                }),
              ),
      ),
    ];
  }
}
