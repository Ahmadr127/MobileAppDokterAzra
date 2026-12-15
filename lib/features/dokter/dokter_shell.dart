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
      CutiTab(
        key: _cutiTabKey,
        api: widget.api,
        doctorName: doc?.fullName ?? widget.user.name,
        doctorSpecialty: doc?.specialty,
      ),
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
        toolbarHeight: 74,
        title: Row(
          children: [
            Container(
              width: 38,
              height: 38,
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
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Text(
                    'Selamat Bertugas,',
                    style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w500, color: Color(0xFF64748B)),
                  ),
                  Text(
                    doc?.fullName ?? widget.user.name,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800),
                  ),
                  if (doc?.ksmName != null) ...[
                    const SizedBox(height: 2),
                    Row(
                      children: [
                        Flexible(
                          child: Text(
                            doc!.ksmName!,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w600, color: AzraColors.pine),
                          ),
                        ),
                        const SizedBox(width: 6),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1),
                          decoration: BoxDecoration(
                            color: AzraColors.mint,
                            borderRadius: BorderRadius.circular(6),
                            border: Border.all(color: AzraColors.pine.withValues(alpha: 0.2)),
                          ),
                          child: Text(
                            doc.isKsmChair ? 'Ketua KSM' : 'Anggota KSM',
                            style: const TextStyle(fontSize: 9.5, fontWeight: FontWeight.w800, color: AzraColors.pine),
                          ),
                        ),
                      ],
                    ),
                  ],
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
              if (mounted) {
                try {
                  final res = await widget.api.get('/doctor/home');
                  if (mounted) {
                    setState(() => _unreadCount = (res['unread_notifications'] as num?)?.toInt() ?? 0);
                  }
                } catch (_) {}
              }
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
      bottomNavigationBar: Container(
        decoration: BoxDecoration(
          color: Colors.white.withValues(alpha: 0.96),
          border: const Border(top: BorderSide(color: Color(0xFFE2E8F0))),
          boxShadow: [
            BoxShadow(
              color: const Color(0xFF0F172A).withValues(alpha: 0.05),
              blurRadius: 16,
              offset: const Offset(0, -4),
            ),
          ],
        ),
        child: SafeArea(
          top: false,
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 6),
            child: Row(
              children: [
                _navItem(0, Icons.home_outlined, Icons.home_rounded, 'Beranda'),
                _navItem(1, Icons.people_outline, Icons.people_rounded, 'Pasien'),
                _navItem(2, Icons.payments_outlined, Icons.payments_rounded, 'Jasmed'),
                _navItem(3, Icons.event_note_outlined, Icons.event_note_rounded, 'Cuti'),
                _navItem(4, Icons.person_outline, Icons.person_rounded, 'Akun'),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _navItem(int idx, IconData icon, IconData activeIcon, String label) {
    final active = _tabIndex == idx;
    return Expanded(
      child: InkWell(
        borderRadius: BorderRadius.circular(12),
        onTap: () => setState(() => _tabIndex = idx),
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 3),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              AnimatedContainer(
                duration: const Duration(milliseconds: 180),
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 4),
                decoration: BoxDecoration(
                  color: active ? AzraColors.mint : Colors.transparent,
                  borderRadius: BorderRadius.circular(999),
                ),
                child: Icon(
                  active ? activeIcon : icon,
                  size: 21,
                  color: active ? AzraColors.pine : const Color(0xFF64748B),
                ),
              ),
              const SizedBox(height: 2),
              Text(
                label,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  fontSize: 11,
                  fontWeight: active ? FontWeight.w800 : FontWeight.w500,
                  color: active ? AzraColors.pine : const Color(0xFF64748B),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
