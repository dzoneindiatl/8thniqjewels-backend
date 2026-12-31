@extends('admin.layout.master')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('assets/libs/dropzone/dropzone.css') }}">
<link href="{{ asset('assets/plugin/tagify/tagify.css') }}" rel="stylesheet" type="text/css" />
@endpush

@section('content')
<!-- Page Header -->
<div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
    <a class="btn btn-dark" href="{{ url()->previous() }}">Back</a>
    <div class="ms-md-1 ms-0">
        <nav>
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('admin-dashboard') }}">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Update Partner Percentage</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row">
    <div class="col-xl-12">
        <form action="{{ route('admin-partners-percentage.update') }}" method="post" enctype="multipart/form-data">
            @csrf
            <div class="card custom-card">
                <div class="card-header">
                    <div class="card-title">
                        Basic Info
                    </div>
                </div>
                <input type="hidden" name="percent_id" value="{{ $percent->id }}">
                <div class="card-body add-products p-0">
                    <div class="p-4">
                        <div class="row gx-5">
                            <div class="col-xxl-12 col-xl-12 col-lg-12 col-md-12">
                                <div class="card custom-card shadow-none mb-0 border-0">
                                    <div class="card-body p-0">
                                        <div class="row gy-3">

                                            <div class="col-xl-6">
                                                <label for="name" class="form-label"><span class="text-danger">*
                                                    </span>Percentage</label>
                                                <input type="text" class="form-control @error('percentage') is-invalid @enderror"  name="percentage" value="{{ $percent->percentage }}" placeholder="Enter Percentage">
                                                @if ($errors->has('percentage'))
                                                <div class=" invalid-feedback">
                                                    {{ $errors->first('percentage') }}
                                                </div>
                                                @endif
                                            </div>

                                            <div class="col-xl-6">
                                                <label for="min_price" class="form-label"><span class="text-danger">*
                                                    </span>Minimum Price</label>
                                                <input type="text" class="form-control @error('min_price') is-invalid @enderror" name="min_price" value="{{ $percent->min_price }}" placeholder="Enter Minimum Price">
                                                @if ($errors->has('min_price'))
                                                <div class=" invalid-feedback">
                                                    {{ $errors->first('min_price') }}
                                                </div>
                                                @endif
                                            </div>

                                            <div class="col-xl-6">
                                                <label for="max_price" class="form-label"><span class="text-danger">*
                                                    </span>Maximum Price</label>
                                                <input type="text" class="form-control @error('max_price') is-invalid @enderror" name="max_price" value="{{ $percent->max_price }}"
                                                    placeholder="Enter Maximum Price">
                                                @if ($errors->has('max_price'))
                                                <div class=" invalid-feedback">
                                                    {{ $errors->first('max_price') }}
                                                </div>
                                                @endif
                                            </div>

                                            <div class="col-xl-6">
                                                <label for="Gender" class="form-label"><span class="text-danger">*
                                                    </span>Status</label>
                                                <select class="js-example-placeholder-single form-control @error('status') is-invalid @enderror"
                                                    name="status">
                                                    <option value="" selected>Select status</option>
                                                    <option value="1" {{ $percent->status == 1 ? 'selected' : '' }}>Active</option>
                                                    <option value="0" {{ $percent->status == 0 ? 'selected' : '' }}>Deactive</option>
                                                </select>
                                                @if ($errors->has('status'))
                                                <div class="invalid-feedback">
                                                    {{ $errors->first('status') }}
                                                </div>
                                                @endif
                                            </div>
                                            <div class="px-4 py-3 border-top border-block-start-dashed d-sm-flex justify-content-end">
                                                <button type="submit" class="btn btn-primary">Update</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>            

@endsection