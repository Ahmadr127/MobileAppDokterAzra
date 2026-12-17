import '../../../core/bloc/base_cubit.dart';
import '../models/cuti_models.dart';
import '../services/cuti_service.dart';

class CutiState {
  final bool loading;
  final String status;
  final String search;
  final LeaveListResponse? data;
  final String? error;

  const CutiState({
    this.loading = true,
    this.status = '',
    this.search = '',
    this.data,
    this.error,
  });
}

class CutiCubit extends BaseCubit<CutiState> {
  final CutiService service;

  CutiCubit(this.service) : super(const CutiState());

  Future<void> load({String? status, String? search}) async {
    final nextStatus = status ?? state.status;
    final nextSearch = search ?? state.search;
    emit(CutiState(loading: true, status: nextStatus, search: nextSearch, data: state.data));
    try {
      final res = await service.fetchLeaves(status: nextStatus, search: nextSearch);
      emit(CutiState(loading: false, status: nextStatus, search: nextSearch, data: res));
    } catch (e) {
      emit(CutiState(loading: false, status: nextStatus, search: nextSearch, data: state.data, error: e.toString()));
    }
  }
}
