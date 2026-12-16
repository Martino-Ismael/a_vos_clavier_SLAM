<?php

namespace App\Http\Controllers;

use App\Models\Tournoi;
use Illuminate\Http\JsonResponse;

class FormatController extends Controller
{
    /**
     * Tirage au sort des poules : les 12 équipes du tournoi
     * réparties au hasard en 3 poules de 4 (A, B, C).
     */
    public function tirerPoules(Tournoi $tournoi): JsonResponse
    {
        $poules = $tournoi->equipes()
            ->inRandomOrder()                 // tirage au sort
            ->pluck('nom')
            ->chunk(4)                        // 3 poules de 4
            ->values()
            ->mapWithKeys(fn ($groupe, $i) => [chr(65 + $i) => $groupe->values()])  // 0 => A, 1 => B, 2 => C
            ->toArray();

        return response()->json(['data' => $poules]);
    }
}