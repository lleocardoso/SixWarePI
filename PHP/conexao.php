<?php
function conectar()
{
    static $conexao = null;
    if ($conexao === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $conexao = new mysqli(
            getenv('LAVRA_DB_HOST') ?: 'localhost',
            getenv('LAVRA_DB_USUARIO') ?: 'root',
            getenv('LAVRA_DB_SENHA') ?: '',
            getenv('LAVRA_DB_NOME') ?: 'lavra'
        );
        $conexao->set_charset('utf8mb4');
        $conexao->query("SET time_zone = '" . date('P') . "'");
    }
    return $conexao;
}

function preparar($sql, $tipos = '', $parametros = [])
{
    $instrucao = conectar()->prepare($sql);
    if ($tipos !== '') {
        $instrucao->bind_param($tipos, ...$parametros);
    }
    $instrucao->execute();
    return $instrucao;
}

function consultar($sql, $tipos = '', $parametros = [])
{
    $instrucao = preparar($sql, $tipos, $parametros);
    $linhas = $instrucao->get_result()->fetch_all(MYSQLI_ASSOC);
    $instrucao->close();
    return $linhas;
}

function modificar($sql, $tipos = '', $parametros = [])
{
    $instrucao = preparar($sql, $tipos, $parametros);
    $afetadas = $instrucao->affected_rows;
    $instrucao->close();
    return $afetadas;
}