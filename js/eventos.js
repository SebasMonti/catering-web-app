APP.modulos.push({
    iniciar:function(){
        document.getElementById('formEvento').addEventListener('submit',function(e){
            e.preventDefault();
            enviar('operaciones','guardar_evento',{
                nombre_cliente:document.getElementById('cliente').value,
                correo_cliente:document.getElementById('correo').value,
                telefono_cliente:document.getElementById('telefono').value,
                fecha_evento:document.getElementById('fechaEvento').value,
                hora_evento:document.getElementById('horaEvento').value,
                lugar:document.getElementById('lugar').value,
                tipo_evento:document.getElementById('tipoEvento').value,
                invitados_confirmados:document.getElementById('invitados').value,
                id_menu:document.getElementById('menuEvento').value
            },function(){e.target.reset();});
        });

        document.getElementById('tablaEventos').addEventListener('click',function(e){
            const boton=e.target.closest('[data-evento]');
            if(!boton)return;

            const item=APP.buscar('evento','id_evento',boton.dataset.evento);
            if(!item)return;

            if(item.estado==='cotizado'){
                enviar('operaciones','confirmar_evento',{id_evento:item.id_evento});
            }
            else if(item.estado==='confirmado'){
                enviar('operaciones','realizar_evento',{id_evento:item.id_evento});
            }
        });
    },

    mostrar:function(){
        APP.opciones(document.getElementById('menuEvento'),'menu','id_menu','nombre');

        document.getElementById('tablaEventos').innerHTML=APP.datos.evento.map(e=>{

            let accion=e.estado==='cotizado'?'Confirmar':e.estado==='confirmado'?'Marcar realizado':'Finalizado';

            return `
                <tr>
                    <td>${e.id_evento}</td>
                    <td>${APP.seguro(e.nombre_cliente)}</td>
                    <td>${APP.seguro(e.fecha_evento)}</td>
                    <td>${e.invitados_confirmados}</td>
                    <td>${APP.seguro(APP.nombre('menu','id_menu',e.id_menu))}</td>
                    <td>
                        <span class="estado ${APP.seguro(e.estado)}">
                            ${APP.seguro(e.estado)}
                        </span>
                    </td>
                    <td>
                        ${e.estado==='cotizado'||e.estado==='confirmado'
                        ?`<button class="boton-pequeno" type="button" data-evento="${e.id_evento}">${accion}</button>`
                        :'-'}
                    </td>
                </tr>
            `;
        }).join('')||'<tr><td colspan="7">No hay eventos registrados.</td></tr>';
    }
});