<?php

namespace App\Http\Controllers;

use App\Models\Lot;
use Illuminate\Support\Facades\Gate;

/** Lotes del caficultor: solo los suyos y sin información de precios ni de otros productores. */
class MyLotController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        abort_unless($user->isGrower() && $user->producer_id, 403, 'Esta pantalla es del caficultor ligado a un productor.');

        return view('mylots.index', ['lots' => Lot::with(Lot::WITH)->where('producer_id', $user->producer_id)->orderByDesc('code')->get()]);
    }

    public function show(Lot $lot)
    {
        abort_unless(auth()->user()->isGrower(), 403);
        Gate::authorize('viewLot', $lot);

        return view('mylots.show', ['lot' => $lot->load([...Lot::WITH, 'farm'])]);
    }
}