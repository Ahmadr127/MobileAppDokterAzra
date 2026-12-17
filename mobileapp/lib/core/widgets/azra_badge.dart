import 'package:flutter/material.dart';
import '../theme/azra_theme.dart';

class AzraBadge extends StatelessWidget {
  final String text;
  final Color background;
  final Color foreground;

  const AzraBadge({
    super.key,
    required this.text,
    required this.background,
    required this.foreground,
  });

  factory AzraBadge.forStatus(String status) {
    switch (status) {
      case 'disetujui':
      case 'sudah_visit':
      case 'cair':
      case 'approved':
        return AzraBadge(
          text: status == 'cair'
              ? 'Cair'
              : (status == 'sudah_visit' ? 'Sudah Visite' : 'Disetujui'),
          background: const Color(0xFFDCFCE7),
          foreground: const Color(0xFF166534),
        );
      case 'ditolak':
      case 'rejected':
        return const AzraBadge(
          text: 'Ditolak',
          background: Color(0xFFFFE4E6),
          foreground: Color(0xFF9F1239),
        );
      case 'dibatalkan':
        return const AzraBadge(
          text: 'Dibatalkan',
          background: Color(0xFFE2E8F0),
          foreground: Color(0xFF334155),
        );
      case 'terverifikasi':
        return const AzraBadge(
          text: 'Terverifikasi',
          background: Color(0xFFDBEAFE),
          foreground: Color(0xFF1E40AF),
        );
      case 'belum_visit':
        return const AzraBadge(
          text: 'Belum Visite',
          background: Color(0xFFFEF3C7),
          foreground: Color(0xFF92400E),
        );
      default:
        return const AzraBadge(
          text: 'Proses',
          background: Color(0xFFFEF3C7),
          foreground: Color(0xFF92400E),
        );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(999),
      ),
      child: Text(
        text,
        style: TextStyle(
          color: foreground,
          fontSize: 11,
          fontWeight: FontWeight.w700,
        ),
      ),
    );
  }
}

class AzraFilterChip extends StatelessWidget {
  final String label;
  final int? count;
  final bool selected;
  final VoidCallback onTap;

  const AzraFilterChip({
    super.key,
    required this.label,
    this.count,
    required this.selected,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: InkWell(
        borderRadius: BorderRadius.circular(999),
        onTap: onTap,
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 180),
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 7),
          decoration: BoxDecoration(
            color: selected ? AzraColors.pine : Colors.white,
            borderRadius: BorderRadius.circular(999),
            border: Border.all(color: selected ? AzraColors.pine : AzraColors.border),
            boxShadow: selected
                ? [BoxShadow(color: AzraColors.pine.withValues(alpha: 0.25), blurRadius: 8, offset: const Offset(0, 2))]
                : null,
          ),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                label,
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w700,
                  color: selected ? Colors.white : const Color(0xFF334155),
                ),
              ),
              if (count != null) ...[
                const SizedBox(width: 6),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1),
                  decoration: BoxDecoration(
                    color: selected ? Colors.white.withValues(alpha: 0.22) : AzraColors.mint,
                    borderRadius: BorderRadius.circular(999),
                  ),
                  child: Text(
                    '$count',
                    style: TextStyle(
                      fontSize: 10,
                      fontWeight: FontWeight.w800,
                      color: selected ? Colors.white : AzraColors.pine,
                    ),
                  ),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}
