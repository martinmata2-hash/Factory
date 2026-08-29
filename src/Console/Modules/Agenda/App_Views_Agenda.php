<?php


use App\Models\Agendas\Agendas;
use Marve\Ela\Core\CurrentUser;
global $params;

$AGENDA = new Agendas(CurrentUser::getDb());
$eventos = $AGENDA->get("0","","date(AgeInicio) >= '" . date('Y-m-d')."'","AgeInicio ASC");
$eventosCalendartio = array();
foreach($eventos as $evento)
{
  $eventosCalendartio[] = [
    'id' => $evento->AgeID,
    'title' => $evento->AgeTitulo,
    'start' => $evento->AgeInicio,
    'end' => $evento->AgeFin,
  ];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <!-- STANDARD JS -->
  <script src="https://cdn.jsdelivr.net/npm/fullcalendar@7.0.2/all/global.js"></script>

  <!-- THEME JS -->
  <script src="https://cdn.jsdelivr.net/npm/fullcalendar@7.0.2/themes/monarch/global.js"></script>

  <!-- STYLESHEETS -->
  <link href='https://cdn.jsdelivr.net/npm/fullcalendar@7.0.2/skeleton.css' rel='stylesheet' />
  <link href='https://cdn.jsdelivr.net/npm/fullcalendar@7.0.2/themes/monarch/theme.css' rel='stylesheet' />
  <link href='https://cdn.jsdelivr.net/npm/fullcalendar@7.0.2/themes/monarch/palettes/blue.css' rel='stylesheet' />
  <script src="https://cdn.jsdelivr.net/npm/fullcalendar@7.0.2/locales-all/global.js"></script>


  <script>
    var calendar;
    var eventos = <?php echo json_encode($eventosCalendartio); ?>;
    document.addEventListener("DOMContentLoaded", function() {
      var calendarEl = document.getElementById("calendar");
      calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: "dayGridMonth",
        headerToolbar: {
          left: 'prev,next today',
          center: 'title',
          right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        locale: "es",        
        dateClick: function(info) {setDate(info.date);},                  
        events: eventos
      });
      calendar.render();
    });
  </script>
</head>

<body>
  <div class="row container-fluid">
    <div class="col-md-8">
      <div id="calendar"></div>
    </div>
    <div class="col-md-4">
      <?php echo \App\Taller\Forms\Agenda::form(); ?>
      <h3>Eventos</h3>
      <ul>
        <li>Evento 1 - 28 de agosto de 2026</li>
        <li>Reunión - 29 de agosto de 2026 a las 10:00 AM</li>
      </ul>
    </div>
</body>
<script type="module">
  import { Form } from "/Dashboard/js/Form/forma.js";

  Forma = new Form(
    $("#agendaForma"), //forma
    $('#submitagendaForma'), //submit button
    "/Dashboard/Ajax/Controller.php", //controller
    "Agenda/store", //accion controller
    "Evento Agregado...", //mensaje al terminar
    refrescar
  );
  $(document).ready(function() 
  {

    $("#agendaForma").on('submit',
      function(event) 
      {
        Forma.handleSubmit(event);
      }); //Asigna submit a Forma

    $(document).on("change", ".valida",
      function() 
      {
        Forma.handleValidation($(this))
      }); //Asigna change a input 	

    <?php
    if (isset($cliente_json)) 
    {
      //Forma/filler.js
      echo "filler($cliente_json,'cliente');";
    }
    ?>
  });
</script>
<script>
  function setDate(date) 
  {
    if ($("#AgeInicio").is(":focus")) 
    {
      $("#AgeInicio").val(formatDateTime(date));
      date = addHours(date, 1);
      $("#AgeFin").val(formatDateTime(date));
    } 
    else if ($("#AgeFin").is(":focus")) 
    {
      $("#AgeFin").val(formatDateTime(date));
    }
  }

  function addHours(date, hours) 
  {
    const d = new Date(date); // copia segura
    d.setHours(d.getHours() + hours);
    return d;
  }

  function addDays(date, days) 
  {
    const d = new Date(date);
    d.setDate(d.getDate() + days);
    return d;
  }

  function formatDateTime(date) 
  {
    const yyyy = date.getFullYear();
    const mm = String(date.getMonth() + 1).padStart(2, '0'); // meses 0-11
    const dd = String(date.getDate()).padStart(2, '0');

    const hh = String(date.getHours()).padStart(2, '0');
    const min = String(date.getMinutes()).padStart(2, '0');
    const ss = String(date.getSeconds()).padStart(2, '0');

    return `${yyyy}-${mm}-${dd} ${hh}:${min}:${ss}`;
  }

  function refrescar(respuesta) 
  {
    var data = 
		{
			accion:"Agenda/agenda",
			data:{datos:"hoy"},
			token:$("#CSRF").val()
		};
		
	//return AjaxPeticiones.request("/Dashboard/AJax/Controller.php",data,function(respuesta){eventos = respuesta;console.log(respuesta); calendar.render();});		
    //calendar.render();
    window.location.reload(); // Por ejemplo, recargar la página 
  }
</script>

</html>