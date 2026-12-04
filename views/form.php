<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>

<?php init_head(); ?>

<div id="wrapper">

    <div class="content">

        <div class="row">

            <div class="col-md-12">

                <div class="panel_s">

                    <div class="panel-body">
    
                        <h4 class="no-margin">

                            <?php
                            echo isset($ordem)
                                ? 'Editar Ordem de Serviço'
                                : 'Nova Ordem de Serviço';
                            ?>

                        </h4>

                        <hr>


                        <?php

                        echo form_open(
                            isset($ordem)
                                ? admin_url(
                                    'ordens_servico/edit/'
                                    . $ordem->id
                                )
                                : admin_url(
                                    'ordens_servico/create'
                                )
                        );

                        ?>


                        <!-- ==========================================
                             EMPRESA
                             ========================================== -->

                        <div class="form-group">

                            <label for="empresa">
                                Empresa <span class="text-danger">*</span>
                            </label>

                            <select
                                name="empresa"
                                id="empresa"
                                class="form-control"
                                required
                                <?php
                                echo (
                                    isset($ordem)
                                    &&
                                    !staff_can(
                                        'edit_company',
                                        'ordens_servico'
                                    )
                                    &&
                                    !is_admin()
                                )
                                    ? 'disabled'
                                    : '';
                                ?>
                            >

                                <option value="">
                                    Selecione uma empresa
                                </option>


                                <?php foreach (
                                    $clientes as $cliente
                                ): ?>

                                    <option
                                        value="<?php
                                            echo (int) $cliente->userid;
                                        ?>"
                                        <?php

                                        if (
                                            isset($ordem) && (
                                                (!empty($ordem->empresa_id) && (int) $ordem->empresa_id === (int) $cliente->userid)
                                                ||
                                                (empty($ordem->empresa_id) && isset($ordem->empresa) && $ordem->empresa === $cliente->company)
                                            )
                                        ) {
                                            echo 'selected';
                                        }

                                        ?>
                                    >

                                        <?php
                                        echo html_escape(
                                            $cliente->company
                                        );
                                        ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <!-- ==========================================
                             TÉCNICO
                             ========================================== -->

                        <div class="form-group">

                            <label for="tecnico">
                                Técnico
                            </label>

                            <select
                                name="tecnico"
                                id="tecnico"
                                class="form-control"
                                <?php

                                if (
                                    isset($ordem)
                                    &&
                                    !staff_can(
                                        'manage_schedule',
                                        'ordens_servico'
                                    )
                                    &&
                                    !is_admin()
                                ) {

                                    echo 'disabled';
                                }

                                ?>
                            >

                                <option value="">
                                    Selecione um técnico
                                </option>


                                <?php foreach (
                                    $tecnicos as $tecnico
                                ): ?>

                                    <?php

                                    $nome_tecnico =
                                        trim(
                                            $tecnico->firstname .
                                            ' ' .
                                            $tecnico->lastname
                                        );

                                    ?>


                                    <option
    value="<?php echo (int) $tecnico->staffid; ?>"
    <?php
    if (
        isset($ordem) && (
            (!empty($ordem->tecnico_id) && (int) $ordem->tecnico_id === (int) $tecnico->staffid)
            ||
            (empty($ordem->tecnico_id) && isset($ordem->tecnico) && trim($ordem->tecnico) === $nome_tecnico)
        )
    ) {
        echo 'selected';
    }
    ?>
>
    <?php echo html_escape($nome_tecnico); ?>
</option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <!-- ==========================================
                             DATA PREVISTA
                             ========================================== -->

                        <div class="form-group">

                            <label for="data_prevista">
                                Data prevista
                            </label>

                            <input
                                type="date"
                                name="data_prevista"
                                id="data_prevista"
                                class="form-control"
                                min="<?php
                                    echo date('Y-m-d');
                                ?>"
                                value="<?php

                                    if (
                                        isset($ordem)
                                        &&
                                        !empty(
                                            $ordem->data_prevista
                                        )
                                    ) {

                                        echo html_escape(
                                            $ordem->data_prevista
                                        );
                                    }

                                ?>"
                                <?php

                                if (
                                    isset($ordem)
                                    &&
                                    !staff_can(
                                        'manage_schedule',
                                        'ordens_servico'
                                    )
                                    &&
                                    !is_admin()
                                ) {

                                    echo 'readonly';
                                }

                                ?>
                            >

                        </div>



                        <?php
                        $osDatasInspecao = isset($ordem->datas_inspecao) ? json_decode((string) $ordem->datas_inspecao, true) : [];
                        if (!is_array($osDatasInspecao)) { $osDatasInspecao = []; }
                        if (!$osDatasInspecao) { $osDatasInspecao = ['']; }
                        $osPecasTroca = isset($ordem->pecas_troca) ? json_decode((string) $ordem->pecas_troca, true) : [];
                        if (!is_array($osPecasTroca)) { $osPecasTroca = []; }
                        $osBloqueada = isset($ordem) && (!empty($ordem->data_realizada) || in_array(mb_strtolower(trim((string) $ordem->status), 'UTF-8'), ['concluída','concluida','concluído','concluido'], true));
                        ?>
                        <div class="form-group">
                            <label>Data(s) da inspeção</label>
                            <div id="os-datas-inspecao">
                                <?php foreach ($osDatasInspecao as $dataInspecao): ?>
                                <div class="input-group os-inspecao-row" style="margin-bottom:6px">
                                    <input
                                        type="date"
                                        name="data_inspecao[]"
                                        class="form-control"
                                        lang="pt-BR"
                                        max="<?php echo date('Y-m-d'); ?>"
                                        value="<?php echo html_escape($dataInspecao); ?>"
                                        <?php echo $osBloqueada ? 'disabled' : ''; ?>
>
                                    <span class="input-group-btn"><button type="button" class="btn btn-default os-remover-inspecao" <?php echo $osBloqueada ? 'disabled' : ''; ?>><i class="fa fa-times"></i></button></span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" id="os-add-inspecao" class="btn btn-default btn-sm" <?php echo $osBloqueada ? 'disabled' : ''; ?>><i class="fa fa-plus"></i> Adicionar outra data</button>
                        </div>

                        <div class="form-group">
                            <label>Peças para troca</label>
                            <div id="os-pecas-troca">
                                <?php foreach ($osPecasTroca as $itemTroca): ?>
                                <div class="row os-peca-row" style="margin-bottom:6px">
                                    <div class="col-md-7"><select name="peca_troca_id[]" class="form-control os-peca-select" <?php echo $osBloqueada ? 'disabled' : ''; ?>><option value="">Selecione uma peça...</option>
                                    <?php foreach (($pecas_estoque ?? []) as $pecaEstoque): ?><option value="<?php echo (int)$pecaEstoque->id; ?>" <?php echo ((int)($itemTroca['peca_id'] ?? 0)===(int)$pecaEstoque->id)?'selected':''; ?>><?php echo html_escape($pecaEstoque->codigo.' - '.$pecaEstoque->nome.' (saldo: '.$pecaEstoque->saldo.' '.$pecaEstoque->unidade.')'); ?></option><?php endforeach; ?>
                                    <option value="indisponivel" <?php echo empty($itemTroca['peca_id'])?'selected':''; ?>>Item indisponível no estoque</option></select></div>
                                    <div class="col-md-3"><input type="number" min="0.001" step="0.001" name="peca_troca_quantidade[]" class="form-control" placeholder="Quantidade" value="<?php echo html_escape($itemTroca['quantidade'] ?? ''); ?>" <?php echo $osBloqueada ? 'disabled' : ''; ?>></div>
                                    <div class="col-md-2"><button type="button" class="btn btn-danger os-remover-peca" <?php echo $osBloqueada ? 'disabled' : ''; ?>><i class="fa fa-trash"></i></button></div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" id="os-add-peca" class="btn btn-default btn-sm" <?php echo $osBloqueada ? 'disabled' : ''; ?>><i class="fa fa-plus"></i> Adicionar peça</button>
                            <p class="text-muted mtop5">A baixa das peças disponíveis será feita uma única vez quando a OS for concluída. Confira o saldo antes de concluir.</p>
                        </div>
                        <div class="form-group">
                            <label>Solicitação de item indisponível no estoque</label>
                            <textarea id="os-pecas-indisponiveis" name="pecas_indisponiveis" class="form-control" rows="3" <?php echo $osBloqueada ? "disabled" : ""; ?> placeholder="Descreva a peça necessária e a quantidade." <?php echo empty($ordem->itens_indisponiveis) ? "style=\"display:none\"" : ""; ?>><?php echo isset($ordem->itens_indisponiveis) ? html_escape($ordem->itens_indisponiveis) : ''; ?></textarea>
                            <p class="text-muted">Esse texto ficará registrado na OS para acompanhamento da pendência do estoque.</p>
                        </div>
                       

                        <!-- ==========================================
                             DATA REALIZADA
                             ========================================== -->

                        <div class="form-group">

                            <label for="data_realizada">
                                Data realizada
                            </label>

                            <input
                                type="date"
                                name="data_realizada"
                                id="data_realizada"
                                class="form-control"
                                max="<?php
                                    echo date('Y-m-d');
                                ?>"
                                value="<?php

                                    if (
                                        isset($ordem)
                                        &&
                                        !empty(
                                            $ordem->data_realizada
                                        )
                                    ) {

                                        echo html_escape(
                                            $ordem->data_realizada
                                        );
                                    }

                                ?>"
                            >

                        </div>


                        <!-- ==========================================
                             STATUS
                             ========================================== -->

                        <div class="form-group">

                            <label for="status">
                                Status
                            </label>

                            <select
                                name="status"
                                id="status"
                                class="form-control"
                            >

                                <option
                                    value="Aberto"
                                    <?php

                                    if (
                                        !isset($ordem)
                                        ||
                                        (
                                            isset($ordem)
                                            &&
                                            $ordem->status === 'Aberto'
                                        )
                                    ) {

                                        echo 'selected';
                                    }

                                    ?>
                                >
                                    Aberto
                                </option>


                                <option
                                    value="Pendente"
                                    <?php

                                    if (
                                        isset($ordem)
                                        &&
                                        $ordem->status === 'Pendente'
                                    ) {

                                        echo 'selected';
                                    }

                                    ?>
                                >
                                    Pendente
                                </option>


                                <option
                                    value="Concluída"
                                    <?php

                                    if (
                                        isset($ordem)
                                        &&
                                        $ordem->status === 'Concluída'
                                    ) {

                                        echo 'selected';
                                    }

                                    ?>
                                >
                                    Concluída
                                </option>

                                <option
                                    value="Cancelado"
                                    <?php

                                    if (
                                        isset($ordem)
                                        &&
                                        $ordem->status === 'Cancelado'
                                    ) {

                                        echo 'selected';
                                    }

                                    ?>
                                >
                                    Cancelado
                                </option>

                            </select>

                        </div>


                        <!-- ==========================================
                             OBSERVAÇÃO
                             ========================================== -->

                        <div class="form-group">

                            <label for="observacao">
                                Observação
                            </label>

                            <textarea
                                name="observacao"
                                id="observacao"
                                class="form-control"
                                rows="5"
                                placeholder="Digite a observação do serviço..."
                            ><?php

                            if (
                                isset($ordem)
                                &&
                                !empty(
                                    $ordem->observacao
                                )
                            ) {

                                echo html_escape(
                                    $ordem->observacao
                                );
                            }

                            ?></textarea>

                        </div>


                        <!-- ==========================================
                             VALOR
                             ========================================== -->

                        <?php if (
                            staff_can(
                                'view_value',
                                'ordens_servico'
                            )
                        ): ?>

                            <div class="form-group">

                                <label for="valor">
                                    Valor
                                </label>

                                <div class="input-group">

                                    <span class="input-group-addon">
                                        R$
                                    </span>

                                    <input
                                        type="number"
                                        name="valor"
                                        id="valor"
                                        class="form-control"
                                        step="0.01"
                                        min="0"
                                        placeholder="0,00"
                                        value="<?php

                                            if (
                                                isset($ordem)
                                                &&
                                                $ordem->valor
                                                !== null
                                            ) {

                                                echo html_escape(
                                                    $ordem->valor
                                                );
                                            }

                                        ?>"
                                    >

                                </div>

                            </div>

                        <?php endif; ?>


                        <hr>


                        <!-- ==========================================
                             BOTÕES
                             ========================================== -->

                        <div class="form-group">

                            <button
                                type="submit"
                                class="btn btn-primary"
                            >

                                <i class="fa fa-save"></i>

                                <?php
                                echo isset($ordem)
                                    ? 'Salvar alterações'
                                    : 'Criar Ordem de Serviço';
                                ?>

                            </button>


                            <?php
                            $statusOsSolicitacao = isset($ordem->status) ? mb_strtolower(trim((string) $ordem->status), 'UTF-8') : '';
                            $statusOsSolicitacao = strtr($statusOsSolicitacao, ['á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ç' => 'c']);
                            $osComDataRealizada = isset($ordem->data_realizada) && !empty($ordem->data_realizada) && $ordem->data_realizada !== '0000-00-00';
                            $osEncerradaParaSolicitacao = in_array($statusOsSolicitacao, ['concluida', 'concluido', 'cancelado', 'cancelada'], true) || $osComDataRealizada;
                            ?>
                            <?php if (isset($ordem) && !$osEncerradaParaSolicitacao) { ?>
                                <button
                                    type="submit"
                                    name="acao_pos_salvar"
                                    value="solicitar_pecas"
                                    class="btn btn-info">
                                    <i class="fa fa-cubes"></i> Solicitar peças
                                </button>
                            <?php } ?>

                            <a
                                href="<?php
                                    echo admin_url(
                                        'ordens_servico'
                                    );
                                ?>"
                                class="btn btn-default"
                            >

                                <i class="fa fa-arrow-left"></i>

                                Voltar

                            </a>

                        </div>


                        <?php echo form_close(); ?>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>



<script>
(function () {
    function iniciarOS() {
        var botaoData = document.getElementById('os-add-inspecao');
        var listaDatas = document.getElementById('os-datas-inspecao');
        var botaoPeca = document.getElementById('os-add-peca');
        var listaPecas = document.getElementById('os-pecas-troca');

        // Adicionar data de inspeção
        if (botaoData && listaDatas) {
            botaoData.addEventListener('click', function () {
                if (botaoData.disabled) return;

                var linha = document.createElement('div');
                linha.className = 'input-group os-inspecao-row';
                linha.style.marginBottom = '6px';

                var campo = document.createElement('input');
                campo.type = 'date';
                campo.name = 'data_inspecao[]';
                campo.className = 'form-control';
                campo.lang = 'pt-BR';
                campo.max = '<?php echo date('Y-m-d'); ?>';

                var grupo = document.createElement('span');
                grupo.className = 'input-group-btn';

                var remover = document.createElement('button');
                remover.type = 'button';
                remover.className = 'btn btn-default os-remover-inspecao';
                remover.innerHTML = '<i class="fa fa-times"></i>';

                grupo.appendChild(remover);
                linha.appendChild(campo);
                linha.appendChild(grupo);
                listaDatas.appendChild(linha);
            });
        }

        // Adicionar peça do estoque
        var opcoesPecas = <?php echo json_encode(array_map(function($p) {
            return [
                'id' => (int) $p->id,
                'label' => $p->codigo . ' - ' . $p->nome .
                    ' (saldo: ' . $p->saldo . ' ' . $p->unidade . ')'
            ];
        }, $pecas_estoque ?? []), JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT); ?>;

        if (botaoPeca && listaPecas) {
            botaoPeca.addEventListener('click', function () {
                if (botaoPeca.disabled) return;

                var linha = document.createElement('div');
                linha.className = 'row os-peca-row';
                linha.style.marginBottom = '6px';

                var colunaSelect = document.createElement('div');
                colunaSelect.className = 'col-md-7';

                var select = document.createElement('select');
                select.name = 'peca_troca_id[]';
                select.className = 'form-control os-peca-select';

                var opcaoInicial = document.createElement('option');
                opcaoInicial.value = '';
                opcaoInicial.textContent = 'Selecione uma peça...';
                select.appendChild(opcaoInicial);

                opcoesPecas.forEach(function (peca) {
                    var opcao = document.createElement('option');
                    opcao.value = peca.id;
                    opcao.textContent = peca.label;
                    select.appendChild(opcao);
                });

                var indisponivel = document.createElement('option');
                indisponivel.value = 'indisponivel';
                indisponivel.textContent = 'Item indisponível no estoque';
                select.appendChild(indisponivel);

                colunaSelect.appendChild(select);

                var colunaQuantidade = document.createElement('div');
                colunaQuantidade.className = 'col-md-3';

                var quantidade = document.createElement('input');
                quantidade.type = 'number';
                quantidade.min = '0.001';
                quantidade.step = '0.001';
                quantidade.name = 'peca_troca_quantidade[]';
                quantidade.className = 'form-control';
                quantidade.placeholder = 'Quantidade';

                colunaQuantidade.appendChild(quantidade);

                var colunaRemover = document.createElement('div');
                colunaRemover.className = 'col-md-2';

                var remover = document.createElement('button');
                remover.type = 'button';
                remover.className = 'btn btn-danger os-remover-peca';
                remover.innerHTML = '<i class="fa fa-trash"></i>';

                colunaRemover.appendChild(remover);

                linha.appendChild(colunaSelect);
                linha.appendChild(colunaQuantidade);
                linha.appendChild(colunaRemover);

                listaPecas.appendChild(linha);
            });
        }

        // Remover linhas
        document.addEventListener('click', function (e) {
            var removerData = e.target.closest('.os-remover-inspecao');

            if (removerData) {
                var linhas = document.querySelectorAll(
                    '#os-datas-inspecao .os-inspecao-row'
                );

                if (linhas.length > 1) {
                    removerData.closest('.os-inspecao-row').remove();
                } else {
                    var campo = removerData.closest('.os-inspecao-row')
                        .querySelector('input');
                    campo.value = '';
                }

                atualizarRegras();
            }

            var removerPeca = e.target.closest('.os-remover-peca');

            if (removerPeca) {
                removerPeca.closest('.os-peca-row').remove();
                atualizarRegras();
            }
        });

        var dataRealizada = document.getElementById('data_realizada');
        var status = document.getElementById('status');
        var obs = document.getElementById('os-pecas-indisponiveis');

        var osConcluida = <?php echo !empty($osBloqueada) ? 'true' : 'false'; ?>;

        
function atualizarRegras() {
    if (!dataRealizada || !status) return;

    if (osConcluida) {
        dataRealizada.disabled = true;
        status.disabled = true;
        return;
    }

    // Se informar a data realizada, a OS poderá ser concluída.
    if (dataRealizada.value) {
        dataRealizada.disabled = false;
        status.value = 'Concluída';
        status.disabled = true;
        return;
    }

    var temData = false;
    document.querySelectorAll('input[name="data_inspecao[]"]').forEach(function (campo) {
        if (campo.value) temData = true;
    });

    var temPeca = false;
    document.querySelectorAll('.os-peca-select').forEach(function (campo) {
        if (campo.value && campo.value !== 'indisponivel') {
            temPeca = true;
        }
    });

    var temProgramacao = temData ||
        temPeca ||
        (obs && obs.value.trim() !== '');

    // Permite informar a data de conclusão.
    dataRealizada.disabled = false;

    if (temProgramacao) {
        status.value = 'Pendente';
        status.disabled = true;
    } else {
        status.disabled = false;
    }
}


        document.addEventListener('change', function (e) {
            if (e.target.matches(
                'input[name="data_inspecao[]"], .os-peca-select, #data_realizada'
            )) {
                atualizarRegras();
            }

            if (e.target.matches('.os-peca-select') && obs) {
                var temIndisponivel = false;

                document.querySelectorAll('.os-peca-select').forEach(function (campo) {
                    if (campo.value === 'indisponivel') {
                        temIndisponivel = true;
                    }
                });

                obs.style.display = (temIndisponivel || obs.value.trim() !== '')
                    ? 'block' : 'none';
            }
        });

        if (obs) {
            obs.addEventListener('input', atualizarRegras);
        }

        atualizarRegras();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', iniciarOS);
    } else {
        iniciarOS();
    }
})();
</script>



<?php init_tail(); ?>