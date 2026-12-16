<?php

namespace App\Http\Controllers;

use Auth;
use Response;
use App\Models\File;
use App\Models\Estagio;
use Illuminate\Http\Request;
use App\Http\Requests\FileRequest;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Gate;
use App\Mail\enviar_relatorio_mail;
use App\Mail\analise_rescisao_mail;
use Illuminate\Support\Facades\Mail;

class FileController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(FileRequest $request)
    {
        $validated = $request->validated();
        if($request->tipoarquivo=="relatorioparcial")
        {
            $file = new File;
            $file->estagio_id = $request->estagio_id;
            $file->original_name = $request->original_name;
            $file->path = $request->file('file')->store('.');
            $file->user_id = Auth::user()->id;
            $file->tipo_documento = 'relatorioparcial';
            $file->save();
            $estagio = Estagio::find($file->estagio_id);
            Mail::queue(new enviar_relatorio_mail($estagio,$file));
            return back()->with('success', 'Arquivo enviado com sucesso');
        } else {
            $file = new File;
            $file->estagio_id = $request->estagio_id;
            $file->original_name = $request->original_name;
            $file->path = $request->file('file')->store('.');
            $file->user_id = Auth::user()->id;
            $file->save();
            return back()->with('success', 'Arquivo enviado com sucesso');
        }

    }

    public function store_relatorio(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:12000|mimes:pdf',
            'original_name' => 'required',
            'estagio_id' => 'required|integer|exists:estagios,id',
        ]);
        $file = new File;
        $file->estagio_id = $request->estagio_id;
        $file->original_name = $request->original_name;
        $file->path = $request->file('file')->store('.');
        $file->user_id = Auth::user()->id;
        $file->tipo_documento = 'Relatorio';
        $file->save();
        $estagio = Estagio::find($file->estagio_id);
        Mail::queue(new analise_rescisao_mail($estagio,$file));
        return back()->with('success', 'Arquivo enviado com sucesso');

    }

    public function ciente_relatorio(File $file)
    {
        if (Gate::allows('parecerista')) {
            $file->tipo_documento = 'relatorioparcial_ciente';
            $file->save();
            request()->session()->flash('alert-success','Parecer de ciência do relatório incluído com sucesso!');  
        } else {
            request()->session()->flash('alert-danger', 'Sem permissão para executar ação');
        }

        return back();

    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\File  $file
     * @return \Illuminate\Http\Response
     */
    public function show(File $file)
    {
        $disk = Storage::disk();

        if (!$file->path || !$disk->exists($file->path)) {
            \Log::warning("Arquivo {$file->id} não encontrado no storage: {$file->path}");
            abort(404, 'Arquivo não encontrado.');
        }

        return $disk->response($file->path, $file->original_name, [
            'Content-Type' => 'application/pdf',
        ], 'inline');
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\File  $file
     * @return \Illuminate\Http\Response
     */
    public function edit(File $file)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\File  $file
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, File $file)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\File  $file
     * @return \Illuminate\Http\Response
     */
    public function destroy(File $file, Estagio $estagio)
    {
        if (Gate::allows('admin')) {
            Storage::delete($file->path);
            $file->delete();
            return back()->with('success', 'Arquivo Deletado'); ;
        }
        abort(403, 'Access denied');
    } 
    
}
