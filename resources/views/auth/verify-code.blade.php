<form method="POST" action="{{ route('verification.code.verify') }}">
    @csrf
    <label for="code">Ingresa el código:</label>
    <input type="text" name="code" id="code" required>
    <button type="submit">Verificar</button>
</form>