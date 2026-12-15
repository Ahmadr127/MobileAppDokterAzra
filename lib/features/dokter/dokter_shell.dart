import 'package:flutter/material.dart';
import '../../core/network/api_client.dart';
import '../../core/theme/azra_theme.dart';
import '../../models/app_models.dart';
import 'akun_tab.dart';
import 'beranda_tab.dart';
import 'cuti_tab.dart';
import 'jasmed_tab.dart';
import 'notifikasi_screen.dart';
import 'pasien_tab.dart';

class DokterShell extends StatefulWidget {
  final ApiClient api;
  final UserProfile user;
  final String fontScale;
  final ValueChanged<String> onFontScaleChanged;
  final VoidCallback onLogout;

  const DokterShell({
    super.key,
    required this.api,
    required this.user,
    required this.fontScale,
    required this.onFontScaleChanged,
    required this.onLogout,
  });

  @override
  State<DokterShell> createState() => _DokterShellState();
}

class _DokterShellState extends State<DokterShell> {
  int _tabIndex = 0;
  int _unreadCount = 0;
  final GlobalKey<CutiTabState> _cutiTabKey = GlobalKey<CutiTabState>();

  @override
  Widget build(BuildContext context) {
    final doc = widget.user.doctor;
    final pages = [
      BerandaTab(
        api: widget.api,
        onUnreadUpdated: (c) => setState(() => _unreadCount = c),
        onOpenAjukanCuti: () {
          setState(() => _tabIndex = 3);
          WidgetsBinding.instance.addPostFrameCallback((_) {
            _cutiTabKey.currentState?.openAjukanCuti();
          });
        },
        onOpenRiwayatCuti: () => setState(() => _tabIndex = 3),
      ),
      PasienTab(api: widget.api),
      JasmedTab(api: widget.api),
      CutiTab(key: _cutiTabKey, api: widget.api),
      AkunTab(
        api: widget.api,
        user: widget.user,
        currentFontScale: widget.fontScale,
        onFontScaleChanged: widget.onFontScaleChanged,
        onLogout: widget.onLogout,
      ),
    ];

    return Scaffold(
      appBar: AppBar(
        toolbarHeight: 68,
        title: Row(
          children: [
            Container(
              width: 36,
              height: 36,
              padding: const EdgeInsets.all(5),
              decoration: BoxDecoration(
                color: AzraColors.mint,
                borderRadius: BorderRadius.circular(10),
              ),
              child: Image.asset('assets/images/logo.png', fit: BoxFit.contain),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    doc?.fullName ?? widget.user.name,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800),
                  ),
                  if (doc?.ksmName != null)
                    Text(
                      '${doc!.ksmName} • ${doc.isKsmChair ? 'Ketua KSM' : 'Anggota KSM'}',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: AzraColors.pine),
                    ),
                ],
              ),
            ),
          ],
        ),
        actions: [
          IconButton(
            onPressed: () async {
              await Navigator.of(context).push(
                MaterialPageRoute(builder: (_) => NotifikasiScreen(api: widget.api)),
              );
            },
            icon: Stack(
              clipBehavior: Clip.none,
              children: [
                const Icon(Icons.notifications_outlined),
                if (_unreadCount > 0)
                  Positioned(
                    right: -4,
                    top: -4,
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1),
                      decoration: BoxDecoration(
                        color: const Color(0xFFE11D48),
                        borderRadius: BorderRadius.circular(999),
                      ),
                      child: Text(
                        _unreadCount > 99 ? '99+' : '$_unreadCount',
                        style: const TextStyle(color: Colors.white, fontSize: 9, fontWeight: FontWeight.w800),
                      ),
                    ),
                  ),
              ],
            ),
          ),
        ],
      ),
      body: IndexedStack(index: _tabIndex, children: pages),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _tabIndex,
        indicatorColor: AzraColors.mint,
        onDestinationSelected: (i) => setState(() => _tabIndex = i),
        destinations: const [
          NavigationDestination(icon: Icon(Icons.home_outlined), selectedIcon: Icon(Icons.home, color: AzraColors.pine), label: 'Beranda'),
          NavigationDestination(icon: Icon(Icons.people_outline), selectedIcon: Icon(Icons.people, color: AzraColors.pine), label: 'Pasien'),
          NavigationDestination(icon: Icon(Icons.payments_outlined), selectedIcon: Icon(Icons.payments, color: AzraColors.pine), label: 'Jasmed'),
          NavigationDestination(icon: Icon(Icons.event_note_outlined), selectedIcon: Icon(Icons.event_note, color: AzraColors.pine), label: 'Cuti'),
          NavigationDestination(icon: Icon(Icons.person_outline), selectedIcon: Icon(Icons.person, color: AzraColors.pine), label: 'Akun'),
        ],
      ),
    );
  }
}
