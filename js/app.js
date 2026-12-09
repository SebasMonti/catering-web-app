function peticion(url, datos, callback) {
    const opciones = datos ? { method: 'POST', body: datos } : {};
    fetch(url, opciones)
        .then(function(res) { return res.json(); })
        .then(function(data) { callback(data); })
        .catch(function() { APP.aviso('Error de conexión con el servidor.', true); });
}

const APP = {
    key:'catering_sc502_demo_v1', datos:{}, modulos:[],
    iniciar:function(){
        try { const guardado=localStorage.getItem(this.key); this.datos=guardado?JSON.parse(guardado):JSON.parse(JSON.stringify(DATOS_INICIALES)); }
        catch(error){this.datos=JSON.parse(JSON.stringify(DATOS_INICIALES));}
        document.querySelectorAll('[data-vista]').forEach(boton=>boton.addEventListener('click',()=>this.ir(boton.dataset.vista)));
        document.getElementById('reiniciarDatos').addEventListener('click',()=>{
            if(confirm('¿Restablecer todos los datos locales del prototipo?')) {localStorage.removeItem(this.key);location.reload();}
        });
        this.modulos.forEach(modulo=>modulo.iniciar()); this.actualizar();
        this.cargarBD();
    },
    cargarBD:function(){
        const self=this;
        peticion('php/catalogos.php?accion=listar',null,function(cat){
            if(cat.error)return;
            self.datos.categoria=cat.categoria;
            self.datos.unidad=cat.unidad;
            self.datos.rol=cat.rol;
            self.datos.usuario=cat.usuario;
            self.datos.insumo=cat.insumo;
            self.guardar();
        });
        peticion('php/operaciones.php?accion=listar',null,function(op){
            if(op.error)return;
            self.datos.lote=op.lote;
            self.datos.receta=op.receta;
            self.datos.receta_ingrediente=op.receta_ingrediente;
            self.datos.menu=op.menu;
            self.datos.menu_receta=op.menu_receta;
            self.datos.evento=op.evento;
            self.datos.calculo_porciones=op.calculo_porciones;
            self.datos.lista_compras=op.lista_compras;
            self.datos.movimiento_stock=op.movimiento_stock;
            self.datos.sobrante=op.sobrante;
            self.guardar();
        });
    },
    guardar:function(){localStorage.setItem(this.key,JSON.stringify(this.datos));this.actualizar();},
    actualizar:function(){this.modulos.forEach(modulo=>modulo.mostrar());this.panelInicio();},
    ir:function(vista){
        document.querySelectorAll('.vista').forEach(item=>item.classList.toggle('activa',item.id==='vista-'+vista));
        document.querySelectorAll('[data-vista]').forEach(b=>b.classList.toggle('activo',b.dataset.vista===vista));
        this.actualizar();
    },
    aviso:function(texto,error=false){const elemento=document.getElementById('mensajeGlobal');elemento.textContent=texto;elemento.className='mensaje'+(error?' error':'');window.scrollTo(0,0);},
    limpiarAviso:function(){document.getElementById('mensajeGlobal').className='mensaje oculto';},
    siguiente:function(tabla,id){return Math.max(0,...this.datos[tabla].map(item=>Number(item[id])||0))+1;},
    buscar:function(tabla,id,valor){return this.datos[tabla].find(item=>Number(item[id])===Number(valor));},
    nombre:function(tabla,id,valor){const item=this.buscar(tabla,id,valor);return item?(item.nombre||item.nombre_rol):'No encontrado';},
    seguro:function(valor){return String(valor??'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');},
    numero:function(valor){return Number(valor||0).toLocaleString('es-CR',{maximumFractionDigits:2});},
    colones:function(valor){return '₡'+Number(valor||0).toLocaleString('es-CR',{minimumFractionDigits:2,maximumFractionDigits:2});},
    opciones:function(elemento,tabla,id,texto,seleccion){
        const actual=seleccion===undefined?elemento.value:String(seleccion);
        elemento.innerHTML=this.datos[tabla].map(item=>`<option value="${item[id]}">${this.seguro(item[texto])}</option>`).join('');
        if([...elemento.options].some(op=>op.value===actual))elemento.value=actual;
    },
    disponible:function(idInsumo){
        const hoy=new Date().toISOString().slice(0,10);
        return this.datos.lote.filter(l=>Number(l.id_insumo)===Number(idInsumo)&&Number(l.cantidad_actual)>0&&l.fecha_vencimiento>=hoy).reduce((s,l)=>s+Number(l.cantidad_actual),0);
    },
    calcularEvento:function(idEvento){
        const evento=this.buscar('evento','id_evento',idEvento);
        if(!evento)return;
        const lineas=[];
        this.datos.menu_receta.filter(x=>Number(x.id_menu)===Number(evento.id_menu)).forEach(rel=>{
            const receta=this.buscar('receta','id_receta',rel.id_receta);
            if(!receta||Number(receta.rendimiento_porcentaje)<=0)return;
            const factor=Number(receta.rendimiento_porcentaje)/100;
            this.datos.receta_ingrediente.filter(x=>Number(x.id_receta)===Number(rel.id_receta)).forEach(ri=>{
                const cantidad=Number(evento.invitados_confirmados)*Number(ri.cantidad_neta)/factor;
                const existente=lineas.find(x=>Number(x.id_insumo)===Number(ri.id_insumo));
                if(existente)existente.cantidad_bruta+=cantidad;
                else lineas.push({id_insumo:Number(ri.id_insumo),cantidad_bruta:cantidad});
            });
        });
        this.datos.calculo_porciones=this.datos.calculo_porciones.filter(x=>Number(x.id_evento)!==Number(idEvento));
        this.datos.lista_compras=this.datos.lista_compras.filter(x=>Number(x.id_evento)!==Number(idEvento));
        lineas.forEach(item=>{
            const insumo=this.buscar('insumo','id_insumo',item.id_insumo);
            if(!insumo)return;
            const cantidad=Number(item.cantidad_bruta),disp=this.disponible(item.id_insumo),falta=Math.max(0,cantidad-disp);
            this.datos.calculo_porciones.push({id_calculo:this.siguiente('calculo_porciones','id_calculo'),id_evento:Number(idEvento),id_insumo:Number(item.id_insumo),cantidad_bruta:cantidad,costo_estimado:cantidad*Number(insumo.precio_unitario)});
            if(falta>0)this.datos.lista_compras.push({id_compra:this.siguiente('lista_compras','id_compra'),id_evento:Number(idEvento),id_insumo:Number(item.id_insumo),cantidad_faltante:falta,costo_total:falta*Number(insumo.precio_unitario)});
        });
    },
    consumirFEFO:function(idEvento){
        const hoy=new Date().toISOString().slice(0,10);
        let calculos=this.datos.calculo_porciones.filter(c=>Number(c.id_evento)===Number(idEvento));
        if(!calculos.length){this.calcularEvento(idEvento);calculos=this.datos.calculo_porciones.filter(c=>Number(c.id_evento)===Number(idEvento));}
        for(const item of calculos){
            if(this.disponible(item.id_insumo)<Number(item.cantidad_bruta)){
                return {ok:false,mensaje:'Existencia insuficiente para '+this.nombre('insumo','id_insumo',item.id_insumo)+'.'};
            }
        }
        calculos.forEach(item=>{
            let restante=Number(item.cantidad_bruta);
            const lotes=this.datos.lote
                .filter(l=>Number(l.id_insumo)===Number(item.id_insumo)&&Number(l.cantidad_actual)>0&&l.fecha_vencimiento>=hoy)
                .sort((a,b)=>a.fecha_vencimiento.localeCompare(b.fecha_vencimiento));
            for(const l of lotes){
                if(restante<=0)break;
                const tomar=Math.min(Number(l.cantidad_actual),restante);
                l.cantidad_actual=Number((Number(l.cantidad_actual)-tomar).toFixed(2));
                restante=Number((restante-tomar).toFixed(2));
                this.datos.movimiento_stock.push({id_movimiento:this.siguiente('movimiento_stock','id_movimiento'),id_lote:l.id_lote,id_evento:Number(idEvento),tipo_movimiento:'salida',cantidad:tomar,fecha_movimiento:new Date().toISOString()});
                const dSalida=new FormData();
                dSalida.append('id_evento',idEvento);
                dSalida.append('id_lote',l.id_lote);
                dSalida.append('cantidad',tomar);
                dSalida.append('nueva_cantidad',l.cantidad_actual);
                peticion('php/operaciones.php?accion=confirmar_evento',dSalida,function(){});
            }
        });
        return {ok:true};
    },
    panelInicio:function(){
        const d=this.datos;const alertas=d.insumo.filter(i=>this.disponible(i.id_insumo)<Number(i.stock_minimo)).length;
        document.getElementById('panelInicio').innerHTML=`<div class="indicador-grid">
          <div class="indicador">Eventos registrados<strong>${d.evento.length}</strong></div>
          <div class="indicador">Menús disponibles<strong>${d.menu.length}</strong></div>
          <div class="indicador">Insumos bajo mínimo<strong>${alertas}</strong></div>
          <div class="indicador">Registros de sobrantes<strong>${d.sobrante.length}</strong></div>
        </div><div class="tarjeta"><h3>Flujo de trabajo</h3><p>1. Registrar evento → 2. Elegir menú → 3. Calcular insumos y compras → 4. Confirmar evento (descuenta inventario FEFO) → 5. Registrar sobrantes → 6. Consultar reportes.</p><p class="ayuda">Los datos se guardan en este navegador mediante localStorage hasta conectar el back-end PHP/MySQL.</p></div>`;
    }
};
document.addEventListener('DOMContentLoaded',()=>APP.iniciar());
