@extends('errors.layout')
@section('code', '403')
@section('heading', 'Acceso restringido')
@section('message', $exception->getMessage() ?: 'No cuentas con permisos suficientes para acceder a este recurso.')
