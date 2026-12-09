<div class="panel">
  <div class="panel-heading"><i class="icon-question-circle"></i> {l s='Cómo funciona' mod='josratarjetaregalo'}</div>
  <h4>{l s='Venta' mod='josratarjetaregalo'}</h4>
  <ul>
    <li>{l s='Las tarjetas se crean una a una en «Tarjetas en venta»: de importe fijo, de importe a elegir (el cliente escribe el importe entre el mínimo y el máximo) o con un producto tuyo. Al instalar no se crea ninguna.' mod='josratarjetaregalo'}</li>
    <li>{l s='Las de importe fijo y a elegir son productos virtuales (sin envío ni stock) con el IVA y la categoría que elijas en su ficha. Puedes cambiarles la descripción o la posición como a cualquier producto; el precio lo pone el módulo y su imagen es el diseño principal de la tarjeta.' mod='josratarjetaregalo'}</li>
    <li>{l s='En cada tarjeta eliges qué diseños puede escoger el cliente (todos o solo los que marques) y cuál sale elegido al abrir la ficha.' mod='josratarjetaregalo'}</li>
    <li>{l s='En la ficha, el cliente elige si se la enviamos por email a otra persona (con fecha si quiere) o si se la mandamos a él para entregarla en mano, escribe el mensaje y elige el diseño. Cada tarjeta va en su propia línea del carrito y sus datos se ven en el pedido.' mod='josratarjetaregalo'}</li>
    <li>{l s='Si alguien la añade sin personalizar (por ejemplo desde un listado), se le envía a él para que la entregue.' mod='josratarjetaregalo'}</li>
  </ul>
  <h4>{l s='Cuando se paga el pedido' mod='josratarjetaregalo'}</h4>
  <ul>
    <li>{l s='Al pasar a un estado "pagado" de Ajustes se crea un vale de PrestaShop por tarjeta (código XXXX-XXXX-XXXX, válido para cualquier cliente, con uso parcial y la caducidad de Ajustes) y se envían los emails con el PDF: al destinatario y la copia al comprador.' mod='josratarjetaregalo'}</li>
    <li>{l s='Las programadas salen el día elegido a partir de las 8:00.' mod='josratarjetaregalo'}</li>
    <li>{l s='Si el pedido pasa a un estado "anulado o devuelto", se desactiva lo que quede de sus tarjetas y en el listado sale el aviso si ya se había gastado algo.' mod='josratarjetaregalo'}</li>
  </ul>
  <h4>{l s='Cuando se usa' mod='josratarjetaregalo'}</h4>
  <ul>
    <li>{l s='Se escribe el código en el carrito. Si el pedido es menor que el saldo, PrestaShop crea un vale con el resto (mismo código terminado en -2, -3…) y se lo manda por email a quien la ha usado. El módulo lo enlaza a la misma tarjeta, así que el saldo y los usos se siguen aquí.' mod='josratarjetaregalo'}</li>
    <li>{l s='PrestaShop descuenta los vales del importe de los productos. Los portes se pagan con la tarjeta solo si está activado en Ajustes y el saldo llega para todo el pedido; si no, los paga el cliente.' mod='josratarjetaregalo'}</li>
    <li>{l s='No se puede pagar una tarjeta regalo con otra: si el carrito lleva tarjetas, el código se quita.' mod='josratarjetaregalo'}</li>
    <li>{l s='Los vales de tarjeta regalo llevan "josratarjetaregalo" en la descripción y se llaman "Tarjeta regalo <código>", para reconocerlos al pasar los pedidos a FacturaScripts como forma de pago.' mod='josratarjetaregalo'}</li>
  </ul>
  <h4>{l s='Direcciones útiles' mod='josratarjetaregalo'}</h4>
  <ul>
    <li>{l s='Consultar saldo (para el menú o el pie de la tienda):' mod='josratarjetaregalo'} <a href="{$josratr_balance_url|escape:'html':'UTF-8'}" target="_blank">{$josratr_balance_url|escape:'html':'UTF-8'}</a></li>
    <li>{l s='Mis tarjetas regalo (también sale en Mi cuenta):' mod='josratarjetaregalo'} <a href="{$josratr_account_url|escape:'html':'UTF-8'}" target="_blank">{$josratr_account_url|escape:'html':'UTF-8'}</a></li>
    <li>{l s='Envío programado (tarea de Plesk cada 15 minutos):' mod='josratarjetaregalo'} <code>{$josratr_cron_url|escape:'html':'UTF-8'}</code></li>
  </ul>
</div>
