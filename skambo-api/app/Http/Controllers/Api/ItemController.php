<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Item;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ItemController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Item::query();

        // Exemplo de filtro por category_id
        if ($request->has('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // Exemplo de filtro por nome (busca parcial)
        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $query->where('status', 1);

        // Retorna a lista de itens paginada ou completa

        return response()->json(
        // ⭐️ Alteração AQUI: Adicionar 'photos' à lista de relacionamentos
            $query->with(['user', 'photos'])->paginate(15)
        );
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // 1. Validação dos Dados (Incluindo Fotos)
        $request->validate([
            'name' => 'required|string|max:255',
            'obs' => 'nullable|string|max:100',
            'category_id' => 'required|integer',
            'status' => 'required|integer',

            // Regras para as fotos:
            'photos' => 'required|array|min:1', // Deve ser um array e ter no mínimo 1 item
            'photos.*' => 'image|max:2048|mimes:jpeg,png,jpg,gif', // Cada item deve ser uma imagem, máx 2MB, formatos permitidos
        ]);

        // Usamos uma transação para garantir que, se o upload das fotos falhar, o Item não seja criado.
        DB::beginTransaction();

        try {
            // 2. Criação do Item
            $item = Item::create([
                'name' => $request->name,
                'obs' => $request->obs,
                'category_id' => $request->category_id,
                'status' => $request->status,
                'user_id' => auth()->id(),
            ]);

            $photoRecords = [];

            // 3. Processamento e Criação das Fotos
            foreach ($request->file('photos') as $photoFile) {
                // Salva o arquivo no storage do Laravel (ex: storage/app/public/items)
                // Retorna o caminho onde o arquivo foi salvo (ex: items/hash.jpg)
                $path = $photoFile->store('items', 'public');

                // Armazena os dados para criação em massa
                $photoRecords[] = [
                    'item_id' => $item->id,
                    'photo' => Storage::url($path), // Obtém a URL pública do arquivo
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            // Cria todas as entradas na tabela 'photos' de uma vez (Mass Insert)
            $item->photos()->insert($photoRecords);

            DB::commit();

            // 4. Retorno (Carrega as fotos recém-criadas para a resposta)
            return response()->json($item->load('photos'), 201); // 201 Created

        } catch (\Exception $e) {
            DB::rollBack();
            // Opcional: Loga o erro $e
            return response()->json(['error' => 'Failed to create item and save photos.', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Item $item)
    {
        // $item já está injetado pelo Laravel (Route Model Binding)
        return response()->json($item->load('user'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Item $item)
    {
        // 🚨 VERIFICAÇÃO DE PROPRIEDADE
        if ($item->user_id !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized: You do not own this item.'], 403);
        }

        // Validação dos dados
        $request->validate([
            'name' => 'sometimes|string|max:255',
            'obs' => 'nullable|string|max:100',
            'category_id' => 'sometimes|integer',
            'status' => 'sometimes|integer',
        ]);

        $item->update($request->all());

        return response()->json($item);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Item $item)
    {
        // 🚨 VERIFICAÇÃO DE PROPRIEDADE
        if ($item->user_id !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized: You do not own this item.'], 403);
        }

        $item->delete();

        return response()->json(['message' => 'Item deleted successfully.'], 204); // 204 No Content
    }
}
