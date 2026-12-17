import '../../../core/bloc/base_cubit.dart';
import '../services/dashboard_service.dart';

class DashboardState {
  final String section;
  final bool loading;
  final String statusFilter;
  final String ksmFilter;
  final String searchQuery;

  const DashboardState({
    this.section = 'home',
    this.loading = true,
    this.statusFilter = '',
    this.ksmFilter = '',
    this.searchQuery = '',
  });

  DashboardState copyWith({
    String? section,
    bool? loading,
    String? statusFilter,
    String? ksmFilter,
    String? searchQuery,
  }) {
    return DashboardState(
      section: section ?? this.section,
      loading: loading ?? this.loading,
      statusFilter: statusFilter ?? this.statusFilter,
      ksmFilter: ksmFilter ?? this.ksmFilter,
      searchQuery: searchQuery ?? this.searchQuery,
    );
  }
}

class DashboardCubit extends BaseCubit<DashboardState> {
  final DashboardService service;

  DashboardCubit(this.service) : super(const DashboardState());

  void setSection(String section, {String status = ''}) {
    emit(DashboardState(section: section, loading: true, statusFilter: status));
  }
}
