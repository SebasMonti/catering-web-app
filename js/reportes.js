// Registro de sobrantes, indicadores, reportes y panel de administracion. - JLA - Parte 4
APP.modulos.push({
    iniciar:function(){
        document.getElementById('formUsuarioAdmin').addEventListener('submit',function(e){
            e.preventDefault();
            enviar('catalogos','guardar_usuario',{
                nombre:document.getElementById('nombreUsuarioAdmin').value,
                correo:document.getElementById('correoUsuarioAdmin').value,
                clave:document.getElementById('claveUsuarioAdmin').value,
                id_rol:document.getElementById('rolUsuarioAdmin').value
            },function(){e.target.reset();});
        });
        document.getElementById('formInsumoAdmin').addEventListener('submit',function(e){
            e.preventDefault();
            enviar('catalogos','guardar_insumo',{
                nombre:document.getElementById('nombreInsumoAdmin').value,
                id_categoria:document.getElementById('categoriaInsumoAdmin').value,
                id_unidad:document.getElementById('unidadInsumoAdmin').value,
                precio_unitario:document.getElementById('precioInsumoAdmin').value,
                stock_minimo:document.getElementById('stockMinInsumoAdmin').value
            },function(){e.target.reset();});
        });
        document.getElementById('formCategoriaAdmin').addEventListener('submit',function(e){
            e.preventDefault();
            enviar('catalogos','guardar_categoria',{
                nombre:document.getElementById('nombreCategoriaAdmin').value
            },function(){e.target.reset();});
        });
        document.getElementById('formUnidadAdmin').addEventListener('submit',function(e){
            e.preventDefault();
            enviar('catalogos','guardar_unidad',{
                nombre:document.getElementById('nombreUnidadAdmin').value,
                abreviatura:document.getElementById('abrevUnidadAdmin').value
            },function(){e.target.reset();});
        });
        document.getElementById('formSobrante').addEventListener('submit',function(e){
            e.preventDefault();
            enviar('operaciones','guardar_sobrante',{
                id_evento:document.getElementById('eventoSobrante').value,
                id_insumo:document.getElementById('insumoSobrante').value,
                cantidad_preparada:document.getElementById('preparado').value,
                cantidad_sobrante:document.getElementById('sobrante').value,
                destino:document.getElementById('destino').value
            },function(){e.target.reset();});
        });
    },
    costoRealEvento:function(idEvento){
        return APP.datos.movimiento_stock.filter(m=>Number(m.id_evento)===Number(idEvento)&&m.tipo_movimiento==='salida').reduce((acc,m)=>{
            const lote=APP.buscar('lote','id_lote',m.id_lote);
            const ins=lote?APP.buscar('insumo','id_insumo',lote.id_insumo):null;
            return acc+(Number(m.cantidad)*Number(ins?.precio_unitario||0));
        },0);
    },
    mostrar:function(){
        APP.opciones(document.getElementById('eventoSobrante'),'evento','id_evento','nombre_cliente');
        APP.opciones(document.getElementById('insumoSobrante'),'insumo','id_insumo','nombre');
        APP.opciones(document.getElementById('categoriaInsumoAdmin'),'categoria','id_categoria','nombre');
        APP.opciones(document.getElementById('unidadInsumoAdmin'),'unidad','id_unidad','nombre');
        APP.opciones(document.getElementById('rolUsuarioAdmin'),'rol','id_rol','nombre_rol');
        const d=APP.datos;
        document.getElementById('tablaSobrantes').innerHTML=d.sobrante.map(s=>{
            const tasa=s.cantidad_preparada>0?s.cantidad_sobrante/s.cantidad_preparada*100:0;
            return `<tr><td>${APP.seguro(APP.buscar('evento','id_evento',s.id_evento)?.nombre_cliente||'')}</td><td>${APP.seguro(APP.nombre('insumo','id_insumo',s.id_insumo))}</td><td>${APP.numero(s.cantidad_preparada)}</td><td>${APP.numero(s.cantidad_sobrante)}</td><td>${APP.seguro(s.destino)}</td><td>${APP.numero(tasa)}%</td></tr>`;
        }).join('')||'<tr><td colspan="6">Todavía no hay sobrantes registrados.</td></tr>';
        const prep=d.sobrante.reduce((s,x)=>s+Number(x.cantidad_preparada),0);
        const sob=d.sobrante.reduce((s,x)=>s+Number(x.cantidad_sobrante),0);
        const costo=d.calculo_porciones.reduce((s,x)=>s+Number(x.costo_estimado),0);
        const costoReal=d.evento.reduce((s,e)=>s+this.costoRealEvento(e.id_evento),0);
        document.getElementById('indicadores').innerHTML=`<div class="indicador-grid">
          <div class="indicador">Eventos<strong>${d.evento.length}</strong></div>
          <div class="indicador">Costo estimado calculado<strong>${APP.colones(costo)}</strong></div>
          <div class="indicador">Costo real consumido<strong>${APP.colones(costoReal)}</strong></div>
          <div class="indicador">Desperdicio registrado<strong>${prep?APP.numero(sob/prep*100):'0'}%</strong></div>
          </div><p class="ayuda">Las cantidades de distintos insumos no son necesariamente comparables si se usan unidades diferentes. El porcentaje total solo es orientativo.</p>`;
        document.getElementById('tablaReportes').innerHTML=d.evento.map(e=>{
            const c=d.calculo_porciones.filter(x=>Number(x.id_evento)===Number(e.id_evento)).reduce((s,x)=>s+Number(x.costo_estimado),0);
            const cReal=this.costoRealEvento(e.id_evento);
            const lista=d.sobrante.filter(x=>Number(x.id_evento)===Number(e.id_evento));
            const preparado=lista.reduce((s,x)=>s+Number(x.cantidad_preparada),0),restante=lista.reduce((s,x)=>s+Number(x.cantidad_sobrante),0);
            return `<tr><td>${APP.seguro(e.nombre_cliente)}</td><td>${e.invitados_confirmados}</td><td>${APP.colones(c)}</td><td>${APP.colones(cReal)}</td><td>${APP.numero(restante)}</td><td>${preparado?APP.numero(restante/preparado*100):'0'}%</td></tr>`;
        }).join('')||'<tr><td colspan="6">No hay eventos.</td></tr>';
        document.getElementById('panelAdmin').innerHTML=`<div class="dos-columnas"><div><h3>Roles definidos</h3><ul class="lista-simple">${d.rol.map(r=>`<li>${APP.seguro(r.nombre_rol)}</li>`).join('')}</ul><h3>Usuarios registrados</h3><ul class="lista-simple">${d.usuario.map(u=>`<li>${APP.seguro(u.nombre)} — ${APP.seguro(u.correo)}</li>`).join('')}</ul></div><div><h3>Categorías</h3><ul class="lista-simple">${d.categoria.map(c=>`<li>${APP.seguro(c.nombre)}</li>`).join('')}</ul><h3>Unidades</h3><ul class="lista-simple">${d.unidad.map(u=>`<li>${APP.seguro(u.nombre)} (${APP.seguro(u.abreviatura)})</li>`).join('')}</ul><h3>Insumos</h3><ul class="lista-simple">${d.insumo.map(i=>`<li>${APP.seguro(i.nombre)} — ${APP.colones(i.precio_unitario)} (mín: ${APP.numero(i.stock_minimo)})</li>`).join('')}</ul></div></div>`;
    }
});
