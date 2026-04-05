<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Kreait\Laravel\Firebase\Facades\Firebase;

class FirestoreController extends Controller
{
    protected $firestore;

    public function __construct()
    {
        // Initialize Firestore
        $this->firestore = Firebase::firestore();
    }

    /**
     * Create a new document in the 'users' collection
     */
    public function store()
    {
        $database = $this->firestore->database();
        
        // 'users' is the collection name
        $newUser = $database->collection('users')->newDocument();
        
        $newUser->set([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'role' => 'admin',
            'created_at' => new \DateTime(),
        ]);

        return response()->json(['message' => 'User created', 'id' => $newUser->id()]);
    }

    /**
     * Read documents from the 'users' collection
     */
    public function index()
    {
        $database = $this->firestore->database();
        $documents = $database->collection('users')->documents();

        $users = [];
        foreach ($documents as $document) {
            if ($document->exists()) {
                $users[] = array_merge(['id' => $document->id()], $document->data());
            }
        }

        return response()->json($users);
    }
}