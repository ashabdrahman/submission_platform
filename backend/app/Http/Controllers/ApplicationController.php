<?php

namespace App\Http\Controllers;

use App\Models\Application;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return Application::with('partner')->get();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'applicant_name' => 'required|string|max:255',
            'applicant_email' => 'required|email|max:255',
            'partner_id' => 'required|exists:partners,id',
            'status' => 'required|string|in:new,verified,rejected,approved',
            'remarks' => 'nullable|string',
        ]);

        $application = Application::create(array_merge($request->all(), ['user_id' => auth()->id()]));
        return response()->json($application, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Application $application)
    {
        return $application->load('partner');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Application $application)
    {
        $request->validate([
            'applicant_name' => 'required|string|max:255',
            'applicant_email' => 'required|email|max:255',
            'partner_id' => 'required|exists:partners,id',
            'status' => 'required|string|in:new,verified,rejected,approved',
            'remarks' => 'nullable|string',
        ]);

        $application->update($request->all());
        return response()->json($application, 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Application $application)
    {
        $application->delete();
        return response()->json(null, 204);
    }
}
