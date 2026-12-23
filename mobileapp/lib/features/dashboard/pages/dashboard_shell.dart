import 'dart:async';
import 'package:flutter/material.dart';
import '../../../core/network/api_client.dart';
import '../../../core/services/fcm_service.dart';
import '../../../core/storage/local_storage.dart';
import '../../../core/theme/azra_theme.dart';
import '../../../core/widgets/azra_widgets.dart';
import '../../auth/models/app_models.dart';
import '../widgets/dashboard_admin_section.dart';
import '../widgets/dashboard_home_section.dart';
import '../widgets/dashboard_leaves_section.dart';
import '../widgets/dashboard_medical_section.dart';
import '../widgets/dashboard_notifications_section.dart';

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
  List<String> _auditActions = [];
  String _searchQuery = '';
  String _reportPeriodStart = '';
  String _reportPeriodEnd = '';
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
      'azra_audit_stats_collapsed',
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
          if (_reportPeriodStart.isNotEmpty) 'period_start': _reportPeriodStart,
          if (_reportPeriodEnd.isNotEmpty) 'period_end': _reportPeriodEnd,
          if (_statusFilter.isNotEmpty) 'status': _statusFilter,
          if (_ksmFilter.isNotEmpty) 'ksm': _ksmFilter,
          if (_searchQuery.length >= 2) 'search': _searchQuery,
        });
        _ksmOptions = (res['ksm_options'] as List<dynamic>? ?? []).map((e) => e.toString()).toList();
        _counts = res['counts'] as Map<String, dynamic>? ?? {};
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
      } else if (_section == 'audit_logs') {
        final res = await widget.api.get('/dashboard/audit-logs', query: {
          if (_statusFilter.isNotEmpty) 'action': _statusFilter,
          if (_searchQuery.length >= 2) 'search': _searchQuery,
        });
        _items = res['data'] as List<dynamic>? ?? [];
        _counts = res['counts'] as Map<String, dynamic>? ?? {};
        _auditActions = (res['actions'] as List<dynamic>? ?? []).map((e) => e.toString()).toList();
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
      await FcmService(widget.api).unregisterDeviceToken();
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
      case 'audit_logs':
        return 'Audit Log Sistem';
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
                    if (u.hasPermission('workflow:view') || u.hasPermission('audit_log:view')) ...[
                      _drawerSection('Pengaturan'),
                      if (u.hasPermission('workflow:view')) _drawerItem('workflows', Icons.format_list_bulleted, 'Workflow Approval'),
                      if (u.hasPermission('audit_log:view')) _drawerItem('audit_logs', Icons.fact_check_outlined, 'Audit Log'),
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
                      style: IconButton.styleFrom(
                        backgroundColor: const Color(0x26F43F5E),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      ),
                      icon: const Icon(Icons.logout, color: Color(0xFFFB7185), size: 20),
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
        child: AnimatedSwitcher(
          duration: const Duration(milliseconds: 220),
          child: _loading
              ? const AzraDashboardSkeleton(key: ValueKey('dash-loading'))
              : ListView(
                  key: ValueKey('dash-$_section'),
                  padding: const EdgeInsets.all(16),
                  children: _buildBody(),
                ),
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

  void _onSearchChanged(String v) {
    _searchDebounce?.cancel();
    _searchDebounce = Timer(const Duration(milliseconds: 300), () {
      _searchQuery = v.trim();
      _loadCurrentSection();
    });
  }

  void _onClearSearch() {
    _searchCtrl.clear();
    _searchQuery = '';
    _loadCurrentSection();
  }

  void _onStatusChanged(String val) {
    setState(() => _statusFilter = val);
    _loadCurrentSection();
  }

  void _onKsmChanged(String val) {
    setState(() => _ksmFilter = val);
    _loadCurrentSection();
  }

  List<Widget> _buildBody() {
    switch (_section) {
      case 'home':
        return buildDashboardHomeSection(
          context: context,
          user: widget.user,
          summary: _summary,
          summaryExpanded: _summaryExpanded,
          onToggleSummaryExpanded: _toggleSummaryExpanded,
          onOpenSectionWithFilter: _openSectionWithFilter,
          isManager: _isManager,
          isDirektur: _isDirektur,
          busyId: _busyId,
          onApproveLeave: _approveLeave,
          onRejectLeave: _rejectLeave,
        );
      case 'leaves':
        return buildDashboardLeavesSection(
          context: context,
          api: widget.api,
          user: widget.user,
          isManager: _isManager,
          isDirektur: _isDirektur,
          summaryExpanded: _isSectionSummaryExpanded('azra_leaves_stats_collapsed'),
          onToggleSummary: () => _toggleSectionSummary('azra_leaves_stats_collapsed'),
          items: _items,
          counts: _counts,
          summary: _summary,
          ksmOptions: _ksmOptions,
          ksmFilter: _ksmFilter,
          statusFilter: _statusFilter,
          onKsmChanged: _onKsmChanged,
          onStatusChanged: _onStatusChanged,
          searchController: _searchCtrl,
          onSearchChanged: _onSearchChanged,
          onClearSearch: _onClearSearch,
          busyId: _busyId,
          onApproveLeave: _approveLeave,
          onRejectLeave: _rejectLeave,
          onDeleteItem: _deleteItem,
        );
      case 'leave_reports':
        return buildDashboardLeaveReportsSection(
          context: context,
          api: widget.api,
          summaryExpanded: _isSectionSummaryExpanded('azra_leave_reports_stats_collapsed'),
          onToggleSummary: () => _toggleSectionSummary('azra_leave_reports_stats_collapsed'),
          items: _items,
          counts: _counts,
          summary: _summary,
          ksmOptions: _ksmOptions,
          ksmFilter: _ksmFilter,
          statusFilter: _statusFilter,
          searchQuery: _searchQuery,
          reportPeriodStart: _reportPeriodStart,
          reportPeriodEnd: _reportPeriodEnd,
          onPeriodStartChanged: (v) {
            setState(() {
              _reportPeriodStart = v;
              if (v.isNotEmpty && _reportPeriodEnd.isNotEmpty && v.compareTo(_reportPeriodEnd) > 0) {
                _reportPeriodEnd = v;
              }
            });
            _loadCurrentSection();
          },
          onPeriodEndChanged: (v) {
            setState(() {
              _reportPeriodEnd = v;
              if (v.isNotEmpty && _reportPeriodStart.isNotEmpty && v.compareTo(_reportPeriodStart) < 0) {
                _reportPeriodStart = v;
              }
            });
            _loadCurrentSection();
          },
          onKsmChanged: _onKsmChanged,
          onStatusChanged: _onStatusChanged,
          searchController: _searchCtrl,
          onSearchChanged: _onSearchChanged,
        );
      case 'jasmed':
        return buildDashboardJasmedSection(
          context: context,
          api: widget.api,
          user: widget.user,
          summaryExpanded: _isSectionSummaryExpanded('azra_jasmed_stats_collapsed'),
          onToggleSummary: () => _toggleSectionSummary('azra_jasmed_stats_collapsed'),
          items: _items,
          counts: _counts,
          amounts: _amounts,
          statusFilter: _statusFilter,
          onStatusChanged: _onStatusChanged,
          searchController: _searchCtrl,
          onSearchChanged: _onSearchChanged,
          onClearSearch: _onClearSearch,
          busyId: _busyId,
          onBusyIdChanged: (id) {
            if (mounted) setState(() => _busyId = id);
          },
          onReload: _loadCurrentSection,
          onDeleteItem: _deleteItem,
        );
      case 'patients':
        return buildDashboardPatientsSection(
          context: context,
          api: widget.api,
          user: widget.user,
          summaryExpanded: _isSectionSummaryExpanded('azra_pasien_stats_collapsed'),
          onToggleSummary: () => _toggleSectionSummary('azra_pasien_stats_collapsed'),
          items: _items,
          searchController: _searchCtrl,
          onSearchChanged: _onSearchChanged,
          onClearSearch: _onClearSearch,
          onReload: _loadCurrentSection,
          onDeleteItem: _deleteItem,
        );
      case 'visits':
        return buildDashboardVisitsSection(
          context: context,
          api: widget.api,
          user: widget.user,
          summaryExpanded: _isSectionSummaryExpanded('azra_jadwal_stats_collapsed'),
          onToggleSummary: () => _toggleSectionSummary('azra_jadwal_stats_collapsed'),
          items: _items,
          counts: _counts,
          statusFilter: _statusFilter,
          onStatusChanged: _onStatusChanged,
          searchController: _searchCtrl,
          onSearchChanged: _onSearchChanged,
          onClearSearch: _onClearSearch,
          onReload: _loadCurrentSection,
          onDeleteItem: _deleteItem,
        );
      case 'users':
        return buildDashboardUsersSection(
          context: context,
          api: widget.api,
          user: widget.user,
          summaryExpanded: _isSectionSummaryExpanded('azra_users_stats_collapsed'),
          onToggleSummary: () => _toggleSectionSummary('azra_users_stats_collapsed'),
          items: _items,
          roleSummary: _roleSummary,
          totalUsers: _totalUsers,
          trashedCount: _trashedCount,
          statusFilter: _statusFilter,
          onStatusChanged: _onStatusChanged,
          searchController: _searchCtrl,
          onSearchChanged: _onSearchChanged,
          onClearSearch: _onClearSearch,
          busyId: _busyId,
          onReload: _loadCurrentSection,
          onRestoreUser: _restoreUser,
          onDeleteItem: _deleteItem,
        );
      case 'roles':
        return buildDashboardRolesSection(
          context: context,
          api: widget.api,
          user: widget.user,
          summaryExpanded: _isSectionSummaryExpanded('azra_roles_stats_collapsed'),
          onToggleSummary: () => _toggleSectionSummary('azra_roles_stats_collapsed'),
          items: _items,
          onReload: _loadCurrentSection,
          onDeleteItem: _deleteItem,
        );
      case 'workflows':
        return buildDashboardWorkflowsSection(
          context: context,
          api: widget.api,
          user: widget.user,
          summaryExpanded: _isSectionSummaryExpanded('azra_workflows_stats_collapsed'),
          onToggleSummary: () => _toggleSectionSummary('azra_workflows_stats_collapsed'),
          items: _items,
          onReload: _loadCurrentSection,
          onDeleteItem: _deleteItem,
        );
      case 'notifications':
        return buildDashboardNotificationsSection(
          api: widget.api,
          summaryExpanded: _isSectionSummaryExpanded('azra_notifications_stats_collapsed'),
          onToggleSummary: () => _toggleSectionSummary('azra_notifications_stats_collapsed'),
          items: _items,
          onReload: _loadCurrentSection,
        );
      case 'audit_logs':
        return buildDashboardAuditLogsSection(
          summaryExpanded: _isSectionSummaryExpanded('azra_audit_stats_collapsed'),
          onToggleSummary: () => _toggleSectionSummary('azra_audit_stats_collapsed'),
          items: _items,
          counts: _counts,
          actionOptions: _auditActions,
          selectedAction: _statusFilter,
          onActionChanged: _onStatusChanged,
          searchController: _searchCtrl,
          onSearchChanged: _onSearchChanged,
          onClearSearch: _onClearSearch,
        );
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
}
