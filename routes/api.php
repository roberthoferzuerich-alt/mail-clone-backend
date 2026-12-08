<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Models\Email;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Mail;
use App\Mail\SentEmail;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    
    Route::post('/logout', [AuthController::class, 'logout']);

    // Mail Accounts
    Route::get('/mail-accounts', function (Request $request) {
        $accounts = $request->user()->mailAccounts()->select(['id', 'email', 'imap_host', 'imap_port', 'smtp_host', 'smtp_port'])->get();
        return response()->json($accounts);
    });

    Route::post('/mail-accounts', function (Request $request) {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'imap_host' => 'required|string',
            'imap_port' => 'required|integer',
            'smtp_host' => 'required|string',
            'smtp_port' => 'required|integer',
        ]);
        
        $account = $request->user()->mailAccounts()->create($validated);
        return response()->json(['message' => 'Account created', 'id' => $account->id], 201);
    });

Route::put('/mail-accounts/{id}', function (Request $request, $id) {
        $account = $request->user()->mailAccounts()->find($id);
        if (!$account) return response()->json(['message' => 'Not found'], 404);

        $validated = $request->validate([
            'email' => 'required|email',
            'imap_host' => 'required|string',
            'imap_port' => 'required|integer',
            'smtp_host' => 'required|string',
            'smtp_port' => 'required|integer',
        ]);

        if ($request->filled('password')) {
            $validated['password'] = $request->password;
        }

        $account->update($validated);
        return response()->json(['message' => 'Account updated']);
    });

    Route::delete('/mail-accounts/{id}', function (Request $request, $id) {
        $account = $request->user()->mailAccounts()->find($id);
        if (!$account) return response()->json(['message' => 'Not found'], 404);

        $account->delete();
        return response()->json(['message' => 'Account deleted']);
    });

    // E-Mail-Zähler

    // E-Mail-Zähler für Ordner abrufen (Ungelesen)
    Route::get('/emails/counts', function (Request $request) {
        $accountId = $request->query('account_id');
        $query = Email::selectRaw('folder, COUNT(*) as count')->where('is_read', false);
        if ($accountId) {
            $query->where('mail_account_id', $accountId);
        } else {
            $query->whereNull('mail_account_id');
        }
        
        $counts = $query->groupBy('folder')
            ->pluck('count', 'folder')
            ->toArray();
        
        return response()->json($counts);
    });

    // Alle E-Mails abrufen (neueste zuerst, mit Filter für Ordner und Suche)
    Route::get('/emails', function (Request $request) {
        $query = Email::query();
        
        $accountId = $request->query('account_id');
        if ($accountId) {
            $query->where('mail_account_id', $accountId);
        } else {
            $query->whereNull('mail_account_id');
        }
        
        $folder = $request->query('folder', 'inbox');
        $query->where('folder', $folder);
        
        if ($request->has('search') && !empty($request->query('search'))) {
            $search = $request->query('search');
            $query->where(function($q) use ($search) {
                $q->where('subject', 'like', "%{$search}%")
                  ->orWhere('sender', 'like', "%{$search}%")
                  ->orWhere('body', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('created_at', 'desc')->get()->map(function ($email) {
            return [
                'id' => $email->id,
                'sender' => $email->sender,
                'subject' => $email->subject,
                'body' => $email->body,
                'isRead' => (bool) $email->is_read,
                'folder' => $email->folder,
                'attachments' => $email->attachments ?? [],
                'date' => $email->created_at->toIso8601String(),
            ];
        });
    });

    // Neue E-Mail anlegen (inklusive Datei-Anhänge)
    Route::post('/emails', function (Request $request) {
        $request->validate([
            'account_id' => 'nullable|integer',
            'sender' => 'required|email',
            'subject' => 'required|string|max:255',
            'body' => 'required|string',
            'attachments.*' => 'file|max:10240',
        ]);

        $attachmentPaths = [];
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('attachments', 'public');
                $attachmentPaths[] = [
                    'name' => $file->getClientOriginalName(),
                    'path' => $path
                ];
            }
        }

        $accountId = $request->input('account_id');
        $account = $accountId ? $request->user()->mailAccounts()->find($accountId) : $request->user()->mailAccounts()->first();

        $email = Email::create([
            'mail_account_id' => $account ? $account->id : null,
            'sender' => $request->sender,
            'subject' => $request->subject,
            'body' => $request->body,
            'is_read' => true,
            'folder' => 'sent',
            'attachments' => $attachmentPaths,
        ]);

        // Dynamische SMTP-Konfiguration laden
        if ($account) {
            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.host' => $account->smtp_host,
                'mail.mailers.smtp.port' => $account->smtp_port,
                'mail.mailers.smtp.encryption' => $account->smtp_port == 465 ? 'ssl' : 'tls',
                'mail.mailers.smtp.username' => $account->email,
                'mail.mailers.smtp.password' => $account->password,
                'mail.from.address' => $account->email,
                'mail.from.name' => $request->user()->name,
            ]);
            
            // Wichtig: Wir müssen Laravel zwingen, die Konfiguration neu zu laden
            app()->singleton('mail.manager', function ($app) {
                return new \Illuminate\Mail\MailManager($app);
            });
            \Illuminate\Support\Facades\Mail::clearResolvedInstance('mail.manager');
        }

        try {
            if (!$account) {
                throw new \Exception("Kein E-Mail-Konto hinterlegt.");
            }
            \Illuminate\Support\Facades\Mail::to($request->sender)->send(new SentEmail($request->subject, $request->body, $attachmentPaths));
        } catch (\Exception $e) {
            \Log::error('Mail sending failed: ' . $e->getMessage());
            return response()->json(['error' => 'Mail sending failed: ' . $e->getMessage()], 500);
        }

        return response()->json($email, 201);
    });

    // E-Mail löschen
    Route::delete('/emails/{id}', function ($id) {
        $email = Email::find($id);
        if ($email) {
            $email->delete();
            return response()->json(['message' => 'Gelöscht']);
        }
        return response()->json(['message' => 'Nicht gefunden'], 404);
    });

    // E-Mail in anderen Ordner verschieben
    Route::patch('/emails/{id}/move', function (Request $request, $id) {
        $request->validate(['folder' => 'required|string']);
        $email = Email::find($id);
        if ($email) {
            $email->update(['folder' => $request->folder]);
            return response()->json(['message' => 'Verschoben']);
        }
        return response()->json(['message' => 'Nicht gefunden'], 404);
    });

    // E-Mail als gelesen markieren
    Route::patch('/emails/{id}/read', function ($id) {
        $email = Email::find($id);
        if ($email) {
            $email->update(['is_read' => true]);
            return response()->json(['message' => 'Als gelesen markiert']);
        }
        return response()->json(['message' => 'Nicht gefunden'], 404);
    });

    // Echte E-Mails über IMAP abrufen
    Route::get('/imap/sync', function (\Illuminate\Http\Request $request) {
        $accountId = $request->query('account_id');
        if (!$accountId) {
            return response()->json(['error' => 'No account_id provided'], 400);
        }

        $account = $request->user()->mailAccounts()->find($accountId);
        if (!$account) {
            return response()->json(['error' => 'Account not found'], 404);
        }

        try {
            $client = \Webklex\IMAP\Facades\Client::make([
                'host'          => $account->imap_host,
                'port'          => $account->imap_port,
                'encryption'    => $account->imap_port == 993 ? 'ssl' : 'tls',
                'validate_cert' => false,
                'username'      => $account->email,
                'password'      => $account->password,
                'protocol'      => 'imap'
            ]);
            $client->connect();

            $folder = $client->getFolder('INBOX');
            $messages = $folder->messages()->all()->setFetchOrderDesc()->limit(20)->get();

            $count = 0;
            foreach($messages as $message) {
                try {
                    $subject = $message->getSubject()[0] ?? 'Kein Betreff';
                    $body = $message->getTextBody() ?? '';
                    if (empty(trim($body))) {
                        $body = $message->getHTMLBody() ?? 'Kein Inhalt';
                    }
                    
                    $from = $message->getFrom()[0]->mail ?? 'unknown@example.com';
                    
                    $exists = \App\Models\Email::where('mail_account_id', $account->id)
                                   ->where('subject', $subject)
                                   ->where('sender', $from)
                                   ->exists();
                    
                    if (!$exists) {
                        \App\Models\Email::create([
                            'mail_account_id' => $account->id,
                            'sender' => $from,
                            'subject' => $subject,
                            'body' => $body,
                            'is_read' => false,
                            'folder' => 'inbox',
                        ]);
                        $count++;
                    }
                } catch (\Exception $msgEx) {
                    \Log::warning('IMAP single message import skipped: ' . $msgEx->getMessage());
                }
            }
            
            return response()->json(['message' => "$count neue E-Mails importiert!"]);
        } catch (\Exception $e) {
            \Log::error('IMAP Error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    });
});
