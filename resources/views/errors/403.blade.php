{{-- 403: Not allowed --}}
@extends('errors.layout')

@section('title', 'Not allowed')
@section('code', '403')
@section('heading', 'You are not allowed to open this page')
@section('message', 'Your account cannot use this page. Please go back to your own start page.')
