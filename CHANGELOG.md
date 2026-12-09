# Cambios

## 1.5.1 — 2026-12-09

- En los listados de la tienda (categorías, búsquedas, carruseles, vista rápida) las tarjetas regalo ya no tienen «Añadir al carrito»: en su lugar sale «Personalizar», que lleva a la ficha de la tarjeta. Vale también para temas que pintan su propio botón de compra, como Warehouse.

## 1.5.0 — 2026-12-09

- Nueva pestaña «Tarjetas en venta»: un listado que empieza vacío y donde creas las tarjetas una a una con «Nueva tarjeta». Cada una puede ser de importe fijo, de importe a elegir por el cliente (con su mínimo y máximo) o un producto tuyo.
- Cada tarjeta tiene su propio IVA y su propia categoría.
- En cada tarjeta eliges qué diseños puede escoger el cliente (todos o solo los que marques) y cuál es el principal. El principal sale elegido en la ficha y es la imagen del producto en la tienda.
- Desde el listado se edita cada tarjeta, se activa o desactiva con un clic y se quita un producto tuyo (vuelve a venderse como un producto normal).
- La tarjeta de importe a elegir ya no muestra importes rápidos: el cliente solo escribe el importe.
- De Ajustes salen los importes, la categoría, el importe libre, los otros productos y el IVA general, porque ahora van en cada tarjeta.
- Al actualizar, las tarjetas que ya tenías pasan solas al listado tal como estaban, y a las que no tenían imagen se les pone la de su diseño.

## 1.4.0 — 2026-12-09

- Al instalar ya no se crea ninguna tarjeta ni ninguna categoría. Las tarjetas se crean cuando escribes los importes en los ajustes y guardas, y puedes añadir más cuando quieras sin tocar las que ya tienes. También puedes usar solo tus propios productos.
- Nuevo ajuste «Categoría de las tarjetas»: eliges entre tus categorías dónde van las tarjetas que crea el módulo. Si la cambias, se pasan a la nueva. Solo si no eliges ninguna se crea «Tarjetas regalo».
- En los ajustes se ven las tarjetas en venta, con enlace a cada producto, incluidos tus productos marcados como tarjeta.
- Al desinstalar solo se desactivan las tarjetas creadas por el módulo; tus propios productos siguen a la venta con el botón normal.
- En las tiendas que ya tienen tarjetas no cambia nada al actualizar.

## 1.3.0 — 2026-12-08

- Nuevo ajuste «La tarjeta paga los portes» (en Uso de la tarjeta, apagado por defecto). Con él activado, si el saldo de la tarjeta llega para todo el pedido, los portes también se pagan con la tarjeta y se descuentan de su saldo. Si no llega, la tarjeta paga los productos y el cliente paga los portes. Apagado, los portes los paga siempre el cliente. Vale también para las tarjetas ya vendidas.
- Al pagar los portes con una tarjeta y gastarla en parte, el saldo que queda es el correcto: PrestaShop restaba los portes dos veces, y también salía mal en el email del vale nuevo.

## 1.2.3 — 2026-12-08

- PDF: arreglado que en algunos visores se montaran las líneas del texto «Cómo se usa» y del mensaje.

## 1.2.2 — 2026-12-08

- PDF de la tarjeta nuevo: folio A4 en vertical con la tarjeta a tamaño real (85,6 × 54 mm, como una de crédito) y marcas para recortar. En la cara van el diseño, el importe, el código y la fecha de caducidad; en el reverso, para quién es, de parte de quién y el mensaje. Debajo se explica cómo usarla.
- La franja del código usa el color de la ficha elegido en los ajustes.

## 1.2.1 — 2026-12-08

- Probado en un PrestaShop 8.2 limpio: ficha, carrito (importe fijo y libre), descuento de grupo, pedido pagado, tarjeta, vale, emails y PDF.
- Arreglado: PrestaShop avisaba de que faltaban los datos pero metía igualmente la tarjeta en el carrito si se usaba el botón del tema o el de los listados. Ahora esa línea se quita al momento.
- Arreglado: al reiniciar o reinstalar el módulo se creaban otra vez los productos de tarjeta. Ahora se reutilizan los que ya había, y las copias que sobran se desactivan.
- Arreglado: la pestaña de ajustes salía descolocada.
- Ficha: los títulos de los campos salen alineados a la izquierda en todos los temas.

## 1.2.0 — 2026-12-08

- Ficha de la tarjeta rehecha: pasos numerados (importe, cómo se entrega, para quién, mensaje y diseño), botones grandes para elegir, vista previa de la tarjeta con el importe y un resumen de lo elegido, y el botón «Añadir al carrito» con la cantidad al final del bloque. Va debajo del precio, en el sitio de las combinaciones.
- Arreglado: los botones «Se la enviamos nosotros» / «Me la enviáis a mí» no cambiaban nada y el botón de abajo no añadía al carrito.
- Arreglado: con el botón del tema (o el de los listados) se podía meter la tarjeta en el carrito sin sus datos, y la de importe libre quedaba a 0 €. Ahora PrestaShop no deja añadirla sin rellenar la ficha, y un pedido con una línea así no genera tarjeta (queda anotado en el registro).
- Arreglado: en PrestaShop 8 y 9 la tarjeta salía más barata (el precio sin IVA en lugar del importe, y con descuento a los profesionales). Ahora una tarjeta de 50 € cuesta 50 € a todos los clientes, salvo que se activen los descuentos en los ajustes.
- Nuevo ajuste «Color de la ficha» para los botones y lo elegido.
- Nuevo hook displayJosraTarjetaRegalo para colocar la ficha en otro sitio de la plantilla.
- Ajustes: los estados de pedido se marcan con casillas normales y la tarea programada muestra también los comandos wget y curl.

## 1.1.1 — 2026-12-08

- La ficha de la tarjeta lleva su propio botón «Añadir al carrito» al final del bloque, con la cantidad al lado. El botón del tema se oculta en esa ficha; si se pulsa otro botón de añadir (barra fija del tema), también pide los datos de la tarjeta.
- Arriba del bloque se muestra el valor de la tarjeta (por ejemplo «Valor: 50,00 €»), aunque el tema enseñe el precio sin IVA a los clientes profesionales.

## 1.1.0 — 2026-12-08

- Nuevo ajuste «Aplicar descuentos a las tarjetas», desactivado por defecto: una tarjeta de 50 € cuesta 50 € a todos los clientes, también a los grupos con descuento (profesionales…), sin reglas de catálogo ni precios específicos. Los cupones del carrito no dependen de esto.
- Ficha más compacta: los dos modos de envío como botones, los datos en dos columnas, mensaje más corto y diseños en miniatura.
- El bloque de personalización se coloca justo encima del botón «Añadir al carrito», con una indicación de que hay que pulsarlo al terminar.

## 1.0.1 — 2026-12-08

- Arreglado: la instalación fallaba con "La propiedad Product->link_rewrite no es válida" en PrestaShop 8 y 9 al crear los productos de tarjeta regalo. Ahora las URLs de los productos son tarjeta-regalo-50, tarjeta-regalo-100… y el nombre lleva el importe con un espacio normal.
- Si al instalar no se pueden crear los productos, el módulo se instala igualmente y al abrir su configuración se reintenta y se dice el motivo.

## 1.0.0 — 2026-12-08

Primera versión.

- Tarjetas regalo de importes fijos (por defecto 50, 100 y 150 €), un producto virtual por importe, y opción de importe libre con mínimo y máximo. También se pueden marcar como tarjeta regalo productos propios (por ejemplo, uno con combinaciones).
- IVA de las tarjetas a elegir en los ajustes; el precio final siempre es el importe.
- En la ficha, el cliente elige si se envía por email a otra persona (con fecha de envío opcional) o si le llega a él para entregarla en mano, escribe un mensaje y elige el diseño. Cada tarjeta va en su línea del carrito con sus datos a la vista en el pedido.
- Al pagarse el pedido se crea un vale de PrestaShop por tarjeta (código XXXX-XXXX-XXXX, uso parcial, caducidad configurable, 12 meses por defecto) y se envían los emails con el PDF imprimible: al destinatario y la copia al comprador.
- Saldo parcial: el resto que crea PrestaShop queda enlazado a la misma tarjeta, con su historial de usos.
- Pedido anulado o devuelto: se desactiva lo que quede de sus tarjetas, con aviso si ya se había gastado algo.
- Se puede juntar o no con otros cupones (ajuste). Una tarjeta regalo no se puede pagar con otra.
- Cinco diseños de serie (clásico, cumpleaños, Navidad, elegante y gracias) y subida de diseños propios.
- Envío programado con tarea de Plesk y, de respaldo, al visitar la tienda.
- Mi cuenta > Mis tarjetas regalo (saldo, PDF y reenvío) y página pública para consultar el saldo con el código.
- Panel: listado con buscador y totales, ficha de cada tarjeta (reenviar, cambiar destinatario o caducidad, desactivar, PDF), alta manual de tarjetas y ayuda.
- Bloque de tarjetas regalo en la ficha del pedido del back-office.
- Actualizaciones y licencia desde el servidor de actualizaciones de josra.
