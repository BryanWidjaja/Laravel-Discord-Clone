@extends('errors.layout')

@section('error_code', '429')
@section('error_heading', 'Too many requests')
@section('error_message', "You're doing that too fast. Wait a moment and try again.")
