import 'package:flutter/material.dart';
import '../../inti/data/app_data_source.dart';
import '../../inti/tema/app_theme.dart';
import '../../inti/widgets/azra_confirm_dialog.dart';
import '../autentikasi/login_screen.dart';
import 'dashboard_doctors_tab.dart';
import 'dashboard_home_tab.dart';
import 'dashboard_jasmed_tab.dart';
import 'dashboard_leaves_tab.dart';
import 'dashboard_notifications_screen.dart';
import 'dashboard_patients_tab.dart';
import 'dashboard_roles_tab.dart';
import 'dashboard_users_tab.dart';
import 'dashboard_visits_tab.dart';

class _DashboardMenuItem {
  final String key;
  final String title;
  final IconData icon;
  final Widget Function() builder;

  const _DashboardMenuItem({
    required this.key,
    required this.title,
    required this.icon,
    required this.builder,
  });
}

class DashboardShell extends StatefulWidget {
  const DashboardShell({super.key});

  @override
  State<DashboardShell> createState() => _DashboardShellState();
}

class _DashboardShellState extends State<DashboardShell> {
  final AppDataSource _dataSource = AppDataSource();
  int _selectedIndex = 0;
  int _unreadNotifCount = 0;

  @override
  void initState() {
    super.initState();
    _unreadNotifCount = _dataSource.dashboardUnreadNotifications;
    _refreshUnreadCount();
  }

  Future<void> _refreshUnreadCount() async {
    try {
      final res = await _dataSource.api.getJson('/dashboard/notifications');
      final unread = (res['unread_count'] as num?)?.toInt() ?? 0;
      _dataSource.dashboardUnreadNotifications = unread;
      if (mounted) {
        setState(() => _unreadNotifCount = unread);
      }
    } catch (_) {}
  }

  Future<void> _openNotifications() async {
    await Navigator.push(
      context,
      MaterialPageRoute(builder: (_) => const DashboardNotificationsScreen()),
    );
    await _refreshUnreadCount();
  }

  void _navigateByKey(String key) {
    final idx = _allowedItems.indexWhere((item) => item.key == key);
    if (idx != -1) {
      setState(() => _selectedIndex = idx);
    }
  }

  List<_DashboardMenuItem> get _allowedItems {
    return [
      _DashboardMenuItem(
        key: 'home',
        title: 'Dashboard',
        icon: Icons.home_outlined,
        builder: () => DashboardHomeTab(onNavigateKey: _navigateByKey),
      ),
      if (_dataSource.canViewLeaves)
        _DashboardMenuItem(
          key: 'leaves',
          title: 'Persetujuan Cuti Dokter',
          icon: Icons.check_circle_outline_rounded,
          builder: () => const DashboardLeavesTab(),
        ),
      if (_dataSource.canViewJasmed)
        _DashboardMenuItem(
          key: 'jasmed',
          title: 'Manajemen Jasmed',
          icon: Icons.monetization_on_outlined,
          builder: () => const DashboardJasmedTab(),
        ),
      if (_dataSource.canViewPatients)
        _DashboardMenuItem(
          key: 'patients',
          title: 'Data Pasien',
          icon: Icons.person_outline_rounded,
          builder: () => const DashboardPatientsTab(),
        ),
      if (_dataSource.canViewVisits)
        _DashboardMenuItem(
          key: 'visits',
          title: 'Jadwal Pasien',
          icon: Icons.calendar_month_outlined,
          builder: () => const DashboardVisitsTab(),
        ),
      if (_dataSource.canViewDoctors)
        _DashboardMenuItem(
          key: 'doctors',
          title: 'Data Dokter',
          icon: Icons.groups_outlined,
          builder: () => const DashboardDoctorsTab(),
        ),
      if (_dataSource.canViewUsers)
        _DashboardMenuItem(
          key: 'users',
          title: 'Manajemen User',
          icon: Icons.manage_accounts_outlined,
          builder: () => const DashboardUsersTab(),
        ),
      if (_dataSource.canViewRoles)
        _DashboardMenuItem(
          key: 'roles',
          title: 'Manajemen Role',
          icon: Icons.verified_user_outlined,
          builder: () => const DashboardRolesTab(),
        ),
    ];
  }

  Future<void> _logout() async {
    final confirmed = await showAzraConfirmDialog(
      context,
      title: 'Konfirmasi Keluar Akun',
      message: 'Apakah Anda yakin ingin keluar dari Dashboard Operasional RS Azra?',
      confirmText: 'Ya, Keluar',
      cancelText: 'Batal',
      isDanger: true,
    );
    if (!confirmed) return;

    await _dataSource.logout();
    if (!mounted) return;
    Navigator.pushAndRemoveUntil(
      context,
      MaterialPageRoute(builder: (_) => const LoginScreen()),
      (_) => false,
    );
  }

  @override
  Widget build(BuildContext context) {
    final isTablet = MediaQuery.of(context).size.width >= 768;
    final items = _allowedItems;
    final safeIndex = _selectedIndex < items.length ? _selectedIndex : 0;
    final pageTitle = items.isNotEmpty ? items[safeIndex].title : 'Dashboard';
    final pageWidget = items.isNotEmpty
        ? items[safeIndex].builder()
        : const Center(child: Text('Tidak ada menu yang tersedia untuk peran Anda.'));

    return Scaffold(
      backgroundColor: const Color(0xFFF1F5F9),
      drawer: isTablet ? null : Drawer(child: _buildSidebar(items, safeIndex, closeDrawerOnTap: true)),
      appBar: isTablet
          ? null
          : AppBar(
              backgroundColor: Colors.white,
              surfaceTintColor: Colors.white,
              shape: const Border(bottom: BorderSide(color: AppColors.cardBorder)),
              title: Row(
                children: [
                  Image.asset('assets/images/logo.png', width: 26, height: 26),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(pageTitle, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold, color: AppColors.textDark)),
                  ),
                ],
              ),
              actions: [
                _buildNotificationButton(),
                const SizedBox(width: 6),
              ],
            ),
      body: isTablet
          ? Row(
              children: [
                SizedBox(width: 245, child: _buildSidebar(items, safeIndex, closeDrawerOnTap: false)),
                Expanded(
                  child: Column(
                    children: [
                      Container(
                        height: 64,
                        padding: const EdgeInsets.symmetric(horizontal: 24),
                        decoration: const BoxDecoration(
                          color: Colors.white,
                          border: Border(bottom: BorderSide(color: AppColors.cardBorder)),
                        ),
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Text(pageTitle, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.bold, color: AppColors.textDark)),
                            _buildNotificationButton(),
                          ],
                        ),
                      ),
                      Expanded(child: pageWidget),
                    ],
                  ),
                ),
              ],
            )
          : pageWidget,
    );
  }

  Widget _buildNotificationButton() {
    return IconButton(
      onPressed: _openNotifications,
      tooltip: 'Notifikasi',
      icon: Stack(
        clipBehavior: Clip.none,
        children: [
          const Icon(Icons.notifications_none_rounded, color: Color(0xFF64748B), size: 22),
          if (_unreadNotifCount > 0)
            Positioned(
              right: -4,
              top: -4,
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 1),
                constraints: const BoxConstraints(minWidth: 16, minHeight: 16),
                decoration: const BoxDecoration(
                  color: Color(0xFFF43F5E),
                  shape: BoxShape.circle,
                ),
                alignment: Alignment.center,
                child: Text(
                  _unreadNotifCount > 99 ? '99+' : '$_unreadNotifCount',
                  style: const TextStyle(color: Colors.white, fontSize: 9, fontWeight: FontWeight.bold),
                ),
              ),
            ),
        ],
      ),
    );
  }

  Widget _buildSidebar(List<_DashboardMenuItem> items, int safeIndex, {required bool closeDrawerOnTap}) {
    return Container(
      color: AppColors.darkPine,
      child: SafeArea(
        child: Column(
          children: [
            Container(
              height: 64,
              padding: const EdgeInsets.symmetric(horizontal: 18),
              decoration: BoxDecoration(
                border: Border(bottom: BorderSide(color: Colors.white.withValues(alpha: 0.1))),
              ),
              child: Row(
                children: [
                  Container(
                    width: 36,
                    height: 36,
                    padding: const EdgeInsets.all(4),
                    decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(10)),
                    child: Image.asset('assets/images/logo.png', fit: BoxFit.contain),
                  ),
                  const SizedBox(width: 10),
                  const Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Text('RS AZRA BOGOR', style: TextStyle(color: Colors.white, fontSize: 13, fontWeight: FontWeight.w800)),
                        Text(
                          'Portal Operasional & Persetujuan',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(color: Color(0xFF6EE7B7), fontSize: 10),
                        ),
                      ],
                    ),
                  ),
                  if (closeDrawerOnTap)
                    IconButton(
                      onPressed: () => Navigator.pop(context),
                      icon: const Icon(Icons.close_rounded, color: Color(0xFFCBD5E1), size: 20),
                      padding: EdgeInsets.zero,
                      constraints: const BoxConstraints(),
                    ),
                ],
              ),
            ),
            const SizedBox(height: 12),
            Expanded(
              child: ListView.separated(
                padding: const EdgeInsets.symmetric(horizontal: 12),
                itemCount: items.length,
                separatorBuilder: (_, _) => const SizedBox(height: 4),
                itemBuilder: (ctx, i) {
                  final active = safeIndex == i;
                  return ListTile(
                    dense: true,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    tileColor: active ? AppColors.primaryPine : Colors.transparent,
                    leading: Icon(items[i].icon, color: active ? Colors.white : const Color(0xFFCBD5E1), size: 20),
                    title: Text(
                      items[i].title,
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: active ? FontWeight.bold : FontWeight.w600,
                        color: active ? Colors.white : const Color(0xFFCBD5E1),
                      ),
                    ),
                    onTap: () {
                      setState(() => _selectedIndex = i);
                      if (closeDrawerOnTap) Navigator.pop(ctx);
                    },
                  );
                },
              ),
            ),
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                border: Border(top: BorderSide(color: Colors.white.withValues(alpha: 0.1))),
              ),
              child: Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          _dataSource.currentUser?.name ?? 'Petugas RS Azra',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.bold),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          _dataSource.roleDisplayLabel.toUpperCase(),
                          style: const TextStyle(color: Color(0xFF6EE7B7), fontSize: 10, fontWeight: FontWeight.w600),
                        ),
                      ],
                    ),
                  ),
                  IconButton(
                    onPressed: _logout,
                    tooltip: 'Keluar',
                    icon: const Icon(Icons.logout_rounded, color: Color(0xFF94A3B8), size: 20),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
