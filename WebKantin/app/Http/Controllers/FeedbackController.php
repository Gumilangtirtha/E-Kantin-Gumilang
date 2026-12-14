<?php

namespace App\Http\Controllers;

use App\Models\Feedback;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class FeedbackController extends Controller
{
    public function latestCount(): JsonResponse
    {
        return response()->json([
            'count' => Feedback::count(),
            'latest_id' => (int) (Feedback::max('id') ?? 0),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function index()
    {
        $feedbacks = Feedback::with(['transaksi', 'kantin'])->latest()->paginate(10);
        $totalFeedbacks = Feedback::count();
        $averageRating = Feedback::avg('rating') ?? 0;
        $fiveStarFeedbacks = Feedback::where('rating', 5)->count();
        $latestFeedbackId = (int) (Feedback::max('id') ?? 0);

        return view('feedback.index', compact(
            'feedbacks',
            'totalFeedbacks',
            'averageRating',
            'fiveStarFeedbacks',
            'latestFeedbackId'
        ));
    }

    public function create()
    {
        return view('feedbacks.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_name' => 'required|string|max:255',
            'message'   => 'required|string|max:1000',
            'rating'    => 'required|integer|min:1|max:5',
        ]);

        Feedback::create($validated);

        return redirect()->route('feedbacks.index')
            ->with('success', 'Feedback submitted successfully!');
    }

    public function toggleApprove($id)
    {
        $feedback = Feedback::findOrFail($id);
        $feedback->update(['is_approved' => !$feedback->is_approved]);

        return redirect()->route('feedbacks.index')
            ->with('success', 'Feedback approval status updated!');
    }

    public function destroy($id)
    {
        $feedback = Feedback::findOrFail($id);

        /*
         * Fase 12 — hapus berkas fisik lebih dulu.
         * Tanpa ini, `storage/app/public/feedbacks` akan penuh file yatim
         * (orphan) yang tidak lagi dirujuk siapa pun.
         */
        $path = $feedback->feedbackImagePath();

        if ($path) {
            try {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($path);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Feedback: gagal hapus berkas', [
                    'path' => $path,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $feedback->delete();

        return redirect()->route('feedbacks.index')
            ->with('success', 'Feedback deleted successfully!');
    }
}