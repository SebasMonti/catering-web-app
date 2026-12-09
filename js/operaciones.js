// Integrante 3: calculo de porciones, compras e inventario FEFO. - Sebastian
APP.modulos.push({
    iniciar:function(){
        document.getElementById('btnCalcular').addEventListener('click',()=>enviar('operaciones','calcular_evento',{id_evento:document.getElementById('eventoCalculo').value}));
        document.getElementById('eventoCalculo').addEventListener('change',()=>this.mostrar());
        document.getElementById('tablaCompras').addEventListener('click',e=>{
            const boton=e.target.closest('[data-comprar]');if(!boton)return;
            const fecha=prompt('Fecha real de vencimiento del lote (AAAA-MM-DD):');if(!fecha)return;
            enviar('operaciones','abastecer',{id_compra:boton.dataset.comprar,fecha_vencimiento:fecha});
        });
        document.getElementById('formLote').addEventListener('submit',function(e){
            e.preventDefault();
            enviar('operaciones','guardar_lote',{
                id_insumo:document.getElementById('insumoLote').value,
                cantidad:document.getElementById('cantidadLote').value,
                fecha_ingreso:document.getElementById('fechaIngreso').value,
                fecha_vencimiento:document.getElementById('fechaVencimiento').value
            },function(){e.target.reset();});
        });
    },
    mostrar:function(){
        APP.opciones(document.getElementById('eventoCalculo'),'evento','id_evento','nombre_cliente');
        APP.opciones(document.getElementById('insumoLote'),'insumo','id_insumo','nombre');
        const id=Number(document.getElementById('eventoCalculo').value);
        const resultados=APP.datos.calculo_porciones.filter(c=>Number(c.id_evento)===id);
        const compras=APP.datos.lista_compras.filter(c=>Number(c.id_evento)===id);
        document.getElementById('resumenCalculo').textContent=resultados.length?'Costo total estimado de insumos: '+APP.colones(resultados.reduce((s,c)=>s+Number(c.costo_estimado),0)):'No hay cálculos para este evento.';
        document.getElementById('tablaCalculos').innerHTML=resultados.map(c=>{
            const ins=APP.buscar('insumo','id_insumo',c.id_insumo),dis=APP.disponible(c.id_insumo);
            return `<tr><td>${APP.seguro(ins?.nombre||'')}</td><td>${APP.numero(c.cantidad_bruta)}</td><td>${APP.numero(dis)}</td><td>${APP.numero(Math.max(0,c.cantidad_bruta-dis))}</td><td>${APP.colones(c.costo_estimado)}</td></tr>`;
        }).join('')||'<tr><td colspan="5">Sin resultados.</td></tr>';
        document.getElementById('tablaCompras').innerHTML=compras.map(c=>`<tr><td>${APP.seguro(APP.nombre('insumo','id_insumo',c.id_insumo))}</td><td>${APP.numero(c.cantidad_faltante)}</td><td>${APP.colones(c.costo_total)}</td><td><button type="button" class="boton-pequeno" data-comprar="${c.id_compra}">Abastecer</button></td></tr>`).join('')||'<tr><td colspan="4">No hay faltantes calculados.</td></tr>';
        const hoy=new Date().toISOString().slice(0,10);
        const lotes=[...APP.datos.lote].sort((a,b)=>a.fecha_vencimiento.localeCompare(b.fecha_vencimiento));
        document.getElementById('tablaLotes').innerHTML=lotes.map(l=>{
            const ins=APP.buscar('insumo','id_insumo',l.id_insumo),unidad=APP.buscar('unidad','id_unidad',ins?.id_unidad);
            const dias=Math.round((new Date(l.fecha_vencimiento+'T12:00:00')-new Date(hoy+'T12:00:00'))/86400000);
            const estado=Number(l.cantidad_actual)<=0?'Agotado':dias<0?'Vencido':dias<=7?'Próximo a vencer':'Vigente';
            return `<tr><td>${l.id_lote}</td><td>${APP.seguro(ins?.nombre||'')}</td><td>${APP.numero(l.cantidad_actual)} ${APP.seguro(unidad?.abreviatura||'')}</td><td>${l.fecha_vencimiento}</td><td class="${dias<=7&&Number(l.cantidad_actual)>0?'nota-baja':''}">${estado}</td></tr>`;
        }).join('');
        document.getElementById('tablaMovimientos').innerHTML=APP.datos.movimiento_stock.map(m=>`<tr><td>${APP.seguro(m.fecha_movimiento.slice(0,10))}</td><td>${m.id_lote}</td><td>${APP.seguro(m.tipo_movimiento)}</td><td>${APP.numero(m.cantidad)}</td><td>${m.id_evento??'-'}</td></tr>`).join('')||'<tr><td colspan="5">No hay movimientos registrados todavía.</td></tr>';
    }
});
