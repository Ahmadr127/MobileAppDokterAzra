import 'package:flutter/material.dart';
import '../../inti/data/app_data_source.dart';
import '../../inti/tema/app_theme.dart';
import '../../inti/widgets/azra_confirm_dialog.dart';
import '../autentikasi/login_screen.dart';
import 'dashboard_doctors_tab.dart';
import 'dashboard_jasmed_tab.dart';
import 'dashboard_leaves_tab.dart';
import 'dashboard_patients_tab.dart';
import 'dashboard_visits_tab.dart';

class DashboardShell extends StatefulWidget {
  const DashboardShell({super.key});

  @override
  State<DashboardShell> createState() => _DashboardShellState();
}

class _DashboardShellState extends State<DashboardShell> {
  final AppDataSource _dataSource = AppDataSource();
  int _selectedIndex = 0;

  static const List<Map<String, dynamic>> _menuItems = [
    {'title': 'Persetujuan Cuti Dokter', 'short': 'Cuti', 'icon': Icons.check_circle_outline_rounded},
    {'title': 'Manajemen Jasmed', 'short': 'Jasmed', 'icon': Icons.monetization_on_outlined},
    {'title': 'Data Pasien', 'short': 'Pasien', 'icon': Icons.person_outline_rounded},
    {'title': 'Jadwal Pasien', 'short': 'Jadwal', 'icon': Icons.calendar_month_outlined},
    {'title': 'Data Dokter', 'short': 'Dokter', 'icon': Icons.groups_outlined},
  ];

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

  Widget _currentPage() {
    switch (_selectedIndex) {
      case 0:
        return const DashboardLeavesTab();
      case 1:
        return const DashboardJasmedTab();
      case 2:
        return const DashboardPatientsTab();
      case 3:
        return const DashboardVisitsTab();
      case 4:
        return const DashboardDoctorsTab();
      default:
        return const DashboardLeavesTab();
    }
  }

  @override
  Widget build(BuildContext context) {
    final isTablet = MediaQuery.of(context).size.width >= 768;
    final pageTitle = _menuItems[_selectedIndex]['title'] as String;

    return Scaffold(
      backgroundColor: const Color(0xFFF1F5F9),
      drawer: isTablet ? null : Drawer(child: _buildSidebar(closeDrawerOnTap: true)),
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
                Container(
                  margin: const EdgeInsets.only(right: 12),
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                  decoration: BoxDecoration(color: AppColors.mintAccent, borderRadius: BorderRadius.circular(20)),
                  child: Text(_dataSource.roleDisplayLabel, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: AppColors.primaryPine)),
                ),
              ],
            ),
      body: isTablet
          ? Row(
              children: [
                SizedBox(width: 245, child: _buildSidebar(closeDrawerOnTap: false)),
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
                            Row(
                              children: [
                                Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 5),
                                  decoration: BoxDecoration(color: AppColors.mintAccent, borderRadius: BorderRadius.circular(20)),
                                  child: Text(_dataSource.roleDisplayLabel, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppColors.primaryPine)),
                                ),
                                const SizedBox(width: 10),
                                Text(_dataSource.currentUser?.name ?? '', style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: AppColors.textDark)),
                              ],
                            ),
                          ],
                        ),
                      ),
                      Expanded(child: _currentPage()),
                    ],
                  ),
                ),
              ],
            )
          : _currentPage(),
      bottomNavigationBar: isTablet
          ? null
          : Container(
              decoration: const BoxDecoration(
                color: Colors.white,
                border: Border(top: BorderSide(color: AppColors.cardBorder)),
              ),
              child: SafeArea(
                top: false,
                child: Padding(
                  padding: const EdgeInsets.symmetric(vertical: 6, horizontal: 2),
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.spaceAround,
                    children: List.generate(_menuItems.length, (i) {
                      final active = _selectedIndex == i;
                      return InkWell(
                        borderRadius: BorderRadius.circular(10),
                        onTap: () => setState(() => _selectedIndex = i),
                        child: Padding(
                          padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                          child: Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Container(
                                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
                                decoration: BoxDecoration(
                                  color: active ? AppColors.mintAccent : Colors.transparent,
                                  borderRadius: BorderRadius.circular(16),
                                ),
                                child: Icon(
                                  _menuItems[i]['icon'] as IconData,
                                  size: 20,
                                  color: active ? AppColors.primaryPine : AppColors.textMuted,
                                ),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                _menuItems[i]['short'] as String,
                                style: TextStyle(
                                  fontSize: 10,
                                  fontWeight: active ? FontWeight.bold : FontWeight.w500,
                                  color: active ? AppColors.primaryPine : AppColors.textMuted,
                                ),
                              ),
                            ],
                          ),
                        ),
                      );
                    }),
                  ),
                ),
              ),
            ),
    );
  }

  Widget _buildSidebar({required bool closeDrawerOnTap}) {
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
                        Text('Portal Operasional', style: TextStyle(color: Color(0xFF6EE7B7), fontSize: 10)),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 12),
            Expanded(
              child: ListView.separated(
                padding: const EdgeInsets.symmetric(horizontal: 12),
                itemCount: _menuItems.length,
                separatorBuilder: (_, __) => const SizedBox(height: 4),
                itemBuilder: (ctx, i) {
                  final active = _selectedIndex == i;
                  return ListTile(
                    dense: true,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    tileColor: active ? AppColors.primaryPine : Colors.transparent,
                    leading: Icon(_menuItems[i]['icon'] as IconData, color: active ? Colors.white : const Color(0xFFCBD5E1), size: 20),
                    title: Text(
                      _menuItems[i]['title'] as String,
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
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(
                    _dataSource.currentUser?.name ?? 'Staff RS Azra',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.bold),
                  ),
                  Text(
                    _dataSource.roleDisplayLabel,
                    style: const TextStyle(color: Color(0xFF6EE7B7), fontSize: 11),
                  ),
                  const SizedBox(height: 10),
                  OutlinedButton.icon(
                    onPressed: _logout,
                    icon: const Icon(Icons.logout_rounded, size: 16),
                    label: const Text('Keluar', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: const Color(0xFFFCA5A5),
                      side: BorderSide(color: Colors.white.withValues(alpha: 0.2)),
                      minimumSize: const Size(double.infinity, 38),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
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
