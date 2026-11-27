import 'package:flutter/material.dart';
import '../../core/theme/app_theme.dart';
import 'login_screen.dart';

class OnboardingScreen extends StatefulWidget {
  const OnboardingScreen({super.key});

  @override
  State<OnboardingScreen> createState() => _OnboardingScreenState();
}

class _OnboardingScreenState extends State<OnboardingScreen> {
  final PageController _pageController = PageController();
  int _currentPage = 0;

  final List<Map<String, String>> _onboardingData = [
    {
      'title': 'Real Pasien App',
      'desc': 'Akses langsung rekam medis dan daftar pasien rawat inap dan rawat jalan DPJP secara akurat dalam satu sentuhan.',
      'icon': 'patient',
    },
    {
      'title': 'Pantau Jadwal Visite',
      'desc': 'Tandai penyelesaian kunjungan pasien bangsal dengan kepastian waktu dan sinkronisasi otomatis ke sistem RS.',
      'icon': 'visit',
    },
    {
      'title': 'Transparansi Real Bill Jasmed',
      'desc': 'Rincian jasa medis per periode dengan fitur privasi masking nominal yang aman dibuka di tempat umum.',
      'icon': 'jasmed',
    },
    {
      'title': 'Pengajuan Cuti 2-Level',
      'desc': 'Delegasikan dokter pengganti Poli dan IGD secara terpisah dengan proses persetujuan transparan dari SDM dan Direksi.',
      'icon': 'leave',
    },
  ];

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: AppBar(
        backgroundColor: Colors.transparent,
        elevation: 0,
        actions: [
          TextButton(
            onPressed: () {
              Navigator.of(context).pushReplacement(
                MaterialPageRoute(builder: (_) => const LoginScreen()),
              );
            },
            child: const Text(
              'Lewati',
              style: TextStyle(color: AppColors.textMuted, fontSize: 14),
            ),
          ),
        ],
      ),
      body: SafeArea(
        child: Column(
          children: [
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 24),
              child: Align(
                alignment: Alignment.centerLeft,
                child: Text(
                  '${_currentPage + 1}/4',
                  style: const TextStyle(
                    color: AppColors.textMuted,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
            ),
            Expanded(
              child: PageView.builder(
                controller: _pageController,
                onPageChanged: (idx) {
                  setState(() => _currentPage = idx);
                },
                itemCount: _onboardingData.length,
                itemBuilder: (context, idx) {
                  return Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 32),
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Container(
                          width: 140,
                          height: 140,
                          decoration: BoxDecoration(
                            color: AppColors.mintAccent,
                            shape: BoxShape.circle,
                            border: Border.all(
                              color: AppColors.primaryPine.withOpacity(0.15),
                              width: 3,
                            ),
                          ),
                          child: Icon(
                            idx == 0
                                ? Icons.people_alt_outlined
                                : idx == 1
                                    ? Icons.event_available_outlined
                                    : idx == 2
                                        ? Icons.account_balance_wallet_outlined
                                        : Icons.beach_access_outlined,
                            size: 64,
                            color: AppColors.primaryPine,
                          ),
                        ),
                        const SizedBox(height: 48),
                        Text(
                          _onboardingData[idx]['title']!,
                          textAlign: TextAlign.center,
                          style: const TextStyle(
                            fontSize: 24,
                            fontWeight: FontWeight.bold,
                            color: AppColors.darkPine,
                          ),
                        ),
                        const SizedBox(height: 16),
                        Text(
                          _onboardingData[idx]['desc']!,
                          textAlign: TextAlign.center,
                          style: const TextStyle(
                            fontSize: 14,
                            color: AppColors.textMuted,
                            height: 1.5,
                          ),
                        ),
                      ],
                    ),
                  );
                },
              ),
            ),
            // Indicator dots
            Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: List.generate(
                _onboardingData.length,
                (i) => Container(
                  margin: const EdgeInsets.symmetric(horizontal: 4),
                  width: _currentPage == i ? 24 : 8,
                  height: 8,
                  decoration: BoxDecoration(
                    color: _currentPage == i ? AppColors.primaryPine : AppColors.cardBorder,
                    borderRadius: BorderRadius.circular(4),
                  ),
                ),
              ),
            ),
            const SizedBox(height: 32),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 24),
              child: ElevatedButton(
                onPressed: () {
                  if (_currentPage < _onboardingData.length - 1) {
                    _pageController.nextPage(
                      duration: const Duration(milliseconds: 300),
                      curve: Curves.easeInOut,
                    );
                  } else {
                    Navigator.of(context).pushReplacement(
                      MaterialPageRoute(builder: (_) => const LoginScreen()),
                    );
                  }
                },
                child: Text(_currentPage == _onboardingData.length - 1 ? 'Mulai Sekarang' : 'Lanjut'),
              ),
            ),
            const SizedBox(height: 32),
          ],
        ),
      ),
    );
  }
}
