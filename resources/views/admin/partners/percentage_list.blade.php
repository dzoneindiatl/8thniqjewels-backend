@extends('admin.layout.master')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('assets/libs/dropzone/dropzone.css') }}">
<link href="{{ asset('assets/plugin/tagify/tagify.css') }}" rel="stylesheet" type="text/css" />
@endpush

@section('content')
<style>
    .actionClass{
        display: flex;
        gap: 7px; 
    }
</style>
@include('admin.layout.response_message')

<div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
    <a class="btn btn-dark" href="{{ url()->previous() }}">Back</a>
    <div class="ms-md-1 ms-0">
        <nav>
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('admin-dashboard') }}">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Create Partner Percentage</li>
            </ol>
        </nav>
    </div>
</div>


<div class="row">
    <div class="col-xl-12">
        <div class="card custom-card">
            <div class="card-header justify-content-between">
                <div class="card-title">
                    Partners
                </div>
                <div class="prism-toggle">
                    <a href="{{ route('admin-partners.percentage-create') }}" class="btn btn-primary"
                        style="margin-right: 10px;">
                        Add New Partner Percentage
                    </a>
                </div>
            </div>

            <div class="container mt-4">
                <button type="button" class="btn btn-outline-primary my-1 me-2" fdprocessedid="g9dg58f"> Total Records:
                    <span class="badge ms-2 totalDataCount">{{ $lists->count() }}</span> </button>
            </div>

            <table class="table table-responsive table-bordered">
                <thead>
                    <tr>
                        <th>Sr No</th>
                        <th>Percentage</th>
                        <th>Min Price</th>
                        <th>Max Price</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($lists as $key =>$list)
                        <tr>
                            <td>{{ $key +1 }}</td>
                            <td>{{ $list->percentage }}%</td>
                            <td>₹ {{ $list->min_price }}</td>
                            <td>₹ {{ $list->max_price }}</td>       
                            <td> 
                                @php
                                    $status = "Deativated"; 
                                    if($list->status == '1'){
                                        $status = "Activated"; 
                                    }    
                                @endphp 
                                <span class="@if($list->status == '1') text-success text-lg @else text-danger text-lg @endif">{{ $status }}</span>
                            </td>
                            <td class="actionClass">
                                <a href="{{route('admin-partners-percentage.edit',$list->id)}}" class="btn btn-info"><i class="ri-edit-line"></i></a>
                                <a href="{{route('admin-partners-percentage.delete',$list->id)}}" class="btn btn-danger"><i class="ri-delete-bin-5-line"></i></button>
                                </a>
                            </td>
                        </tr>
                    @endforeach    
                </tbody>
            </table>
        </div>
    </div>
</div>    
@endsection