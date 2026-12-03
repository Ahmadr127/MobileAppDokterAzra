import 'package:flutter/material.dart';
import '../../inti/tema/app_theme.dart';

class SummaryStatItem {
  final String label;
  final String shortLabel;
  final String value;
  final Color color;
  final Color badgeBg;

  const SummaryStatItem({
    required this.label,
    required this.shortLabel,
    required this.value,
    required this.color,
    required this.badgeBg,
  });
}

class DashboardSummaryBar extends StatefulWidget {
  final String title;
  final List<SummaryStatItem> items;

  const DashboardSummaryBar({
    super.key,
    required this.title,
    required this.items,
  });

  @override
  State<DashboardSummaryBar> createState() => _DashboardSummaryBarState();
}

class _DashboardSummaryBarState extends State<DashboardSummaryBar> {
  bool _collapsed = false;

  @override
  Widget build(BuildContext context) {
    final isTablet = MediaQuery.of(context).size.width >= 768;

    return Container(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
      decoration: const BoxDecoration(
        color: Color(0xFFF1F5F9),
        border: Border(bottom: BorderSide(color: AppColors.cardBorder)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Wrap(
                  spacing: 6,
                  runSpacing: 6,
                  crossAxisAlignment: WrapCrossAlignment.center,
                  children: [
                    Text(widget.title, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppColors.textDark)),
                    if (_collapsed)
                      ...widget.items.map(
                        (item) => Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                          decoration: BoxDecoration(color: item.badgeBg, borderRadius: BorderRadius.circular(20)),
                          child: Text(
                            '${item.shortLabel}: ${item.value}',
                            style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: item.color),
                          ),
                        ),
                      ),
                  ],
                ),
              ),
              InkWell(
                borderRadius: BorderRadius.circular(8),
                onTap: () => setState(() => _collapsed = !_collapsed),
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(color: AppColors.cardBorder),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(
                        _collapsed ? 'Tampilkan Ringkasan' : 'Tutup Ringkasan',
                        style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: AppColors.textMuted),
                      ),
                      const SizedBox(width: 4),
                      Icon(
                        _collapsed ? Icons.keyboard_arrow_down_rounded : Icons.keyboard_arrow_up_rounded,
                        size: 16,
                        color: AppColors.textMuted,
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
          if (!_collapsed) ...[
            const SizedBox(height: 10),
            if (isTablet)
              Row(
                children: [
                  for (int i = 0; i < widget.items.length; i++) ...[
                    if (i > 0) const SizedBox(width: 10),
                    Expanded(child: _card(widget.items[i], compact: false)),
                  ],
                ],
              )
            else
              Column(
                children: [
                  for (int i = 0; i < widget.items.length; i++) ...[
                    if (i > 0) const SizedBox(height: 8),
                    _card(widget.items[i], compact: true),
                  ],
                ],
              ),
          ],
        ],
      ),
    );
  }

  Widget _card(SummaryStatItem item, {required bool compact}) {
    return Container(
      padding: EdgeInsets.symmetric(horizontal: 14, vertical: compact ? 10 : 14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppColors.cardBorder),
      ),
      child: compact
          ? Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Expanded(
                  child: Text(item.label, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: AppColors.textMuted)),
                ),
                Text(item.value, style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: item.color)),
              ],
            )
          : Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(item.label, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: AppColors.textMuted)),
                const SizedBox(height: 6),
                Text(item.value, style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: item.color)),
              ],
            ),
    );
  }
}
