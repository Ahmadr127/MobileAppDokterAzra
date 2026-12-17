import '../../../core/bloc/base_cubit.dart';
import '../models/pasien_models.dart';
import '../services/pasien_service.dart';

class PasienState {
  final bool loading;
  final String status;
  final String search;
  final PasienVisitsResponse? data;
  final String? error;

  const PasienState({
    this.loading = true,
    this.status = '',
    this.search = '',
    this.data,
    this.error,
  });
}

class PasienCubit extends BaseCubit<PasienState> {
  final PasienService service;

  PasienCubit(this.service) : super(const PasienState());

  Future<void> load({String? status, String? search}) async {
    final nextStatus = status ?? state.status;
    final nextSearch = search ?? state.search;
    emit(PasienState(loading: true, status: nextStatus, search: nextSearch, data: state.data));
    try {
      final res = await service.fetchVisits(status: nextStatus, search: nextSearch);
      emit(PasienState(loading: false, status: nextStatus, search: nextSearch, data: res));
    } catch (e) {
      emit(PasienState(loading: false, status: nextStatus, search: nextSearch, data: state.data, error: e.toString()));
    }
  }
}
