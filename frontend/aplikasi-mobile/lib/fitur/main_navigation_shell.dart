import 'package:flutter/material.dart';
import '../inti/data/app_data_source.dart';
import '../inti/tema/app_theme.dart';
import 'beranda/home_screen.dart';
import 'cuti/leaves_screen.dart';
import 'jasmed/jasmed_screen.dart';
import 'notifikasi/notifications_screen.dart';
import 'pasien/patients_screen.dart';
import 'pengaturan/settings_screen.dart';

class MainNavigationShell extends StatefulWidget {
  const MainNavigationShell({super.key});

  @override
  State<MainNavigationShell> createState() => _MainNavigationShellState();
}

class _MainNavigationShellState extends State<MainNavigationShell> {
  final AppDataSource _dataSource = AppDataSource();
  int _selectedIndex = 0;

  void _setTab(int index) {
    setState(() => _selectedIndex = index);
  }

  void _refresh() {
    if (mounted) setState(() {});
  }

  @override
  Widget build(BuildContext context) {
    final pages = [
      HomeScreen(onNavigateTab: _setTab, onDataChanged: _refresh),
      PatientsScreen(onDataChanged: _refresh),
      const JasmedScreen(),
      LeavesScreen(onDataChanged: _refresh),
      const SettingsScreen(),
    ];

    return Scaffold(
      backgroundColor: AppColors.lightSurface,
      appBar: AppBar(
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.white,
        toolbarHeight: 64,
        shape: const Border(bottom: BorderSide(color: AppColors.cardBorder)),
        titleSpacing: 16,
        title: Row(
          children: [
            Container(
              width: 36,
              height: 36,
              padding: const EdgeInsets.all(4),
              decoration: BoxDecoration(
                color: AppColors.mintAccent.withValues(alpha: 0.6),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Image.asset('assets/images/logo.png', fit: BoxFit.contain),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Text(
                    'Selamat Bertugas,',
                    style: TextStyle(fontSize: 11, fontWeight: FontWeight.w500, color: AppColors.textMuted),
                  ),
                  Text(
                    _dataSource.currentDoctor.fullName,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold, color: AppColors.darkPine),
                  ),
                ],
              ),
            ),
          ],
        ),
        actions: [
          Padding(
            padding: const EdgeInsets.only(right: 8),
            child: IconButton(
              tooltip: 'Notifikasi',
              onPressed: () async {
                await Navigator.push(
                  context,
                  MaterialPageRoute(builder: (_) => const NotificationsScreen()),
                );
                _refresh();
              },
              icon: Stack(
                clipBehavior: Clip.none,
                children: [
                  const Icon(Icons.notifications_none_rounded, color: AppColors.textDark, size: 24),
                  if (_dataSource.hasUnreadNotifications)
                    Positioned(
                      right: 1,
                      top: 1,
                      child: Container(
                        width: 8,
                        height: 8,
                        decoration: BoxDecoration(
                          color: Colors.redAccent,
                          shape: BoxShape.circle,
                          border: Border.all(color: Colors.white, width: 1.5),
                        ),
                      ),
                    ),
                ],
              ),
            ),
          ),
        ],
      ),
      body: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 680),
          child: pages[_selectedIndex],
        ),
      ),
      bottomNavigationBar: Container(
        decoration: const BoxDecoration(
          color: Colors.white,
          border: Border(top: BorderSide(color: AppColors.cardBorder)),
        ),
        child: SafeArea(
          top: false,
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: 6, horizontal: 4),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceAround,
              children: [
                _navItem(0, Icons.home_outlined, Icons.home_rounded, 'Beranda'),
                _navItem(1, Icons.people_outline_rounded, Icons.people_rounded, 'Pasien'),
                _navItem(2, Icons.account_balance_wallet_outlined, Icons.account_balance_wallet_rounded, 'Jasmed'),
                _navItem(3, Icons.calendar_today_outlined, Icons.calendar_today_rounded, 'Cuti'),
                _navItem(4, Icons.person_outline_rounded, Icons.person_rounded, 'Akun'),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _navItem(int index, IconData icon, IconData activeIcon, String label) {
    final active = _selectedIndex == index;
    return InkWell(
      borderRadius: BorderRadius.circular(12),
      onTap: () => _setTab(index),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 2),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 4),
              decoration: BoxDecoration(
                color: active ? AppColors.mintAccent : Colors.transparent,
                borderRadius: BorderRadius.circular(20),
              ),
              child: Icon(
                active ? activeIcon : icon,
                size: 22,
                color: active ? AppColors.primaryPine : AppColors.textMuted,
              ),
            ),
            const SizedBox(height: 2),
            Text(
              label,
              style: TextStyle(
                fontSize: 11,
                fontWeight: active ? FontWeight.bold : FontWeight.w500,
                color: active ? AppColors.primaryPine : AppColors.textMuted,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
