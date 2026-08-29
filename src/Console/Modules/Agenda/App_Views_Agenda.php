<?php


use App\Models\Taller\Agendas;
use Marve\Ela\Core\CurrentUser;
use Marve\Ela\Html\Table\Table;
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

$agendaList =  $AGENDA->Pagination(6)->Title("<h3>Agendados</h3>")
  ->Init("AgeID as ID, AgeTitulo as Título,AgeDescripcion as Descripción, AgeInicio as Fecha, AgeCliente")
  ->Condition("date(AgeInicio) >= '" . date('Y-m-d')."'")
  ->Order("AgeInicio ASC")
  ->Show($_GET["page"]??1);
  $TABLE = new Table();
  $TABLE->Inicio("eventos","eventos","<h3>Agendados</h3>","table table-striped table-hover table-bordered table-sm");
  $TABLE->header()->htr()->th("15%","ID")->th("25%","Título")
  ->th("35%","Descripción")->th("20%","Fecha")->th("5%","Entrada")->body();  

foreach($agendaList["data"] as $value)
{  
  $TABLE->tr()->td($value->ID)->td($value->Título)->td($value->Descripción)->td($value->Fecha)
  ->td("<a href='/Dashboard/Recepcion/" . $value->AgeCliente . "?Entrada=" . $value->ID . "' class='btn btn-primary box'>Entrada</a>");  
}
$table = $TABLE->render();
$navegacion = $agendaList["pagination"];
//dd($agendaList);
?>

<style>
.atencion {
  animation: blinkBorder 1s infinite;
}

@keyframes blinkBorder {
  0% {
    box-shadow: 0 0 0 3px rgba(255, 0, 0, 0.0);
  }
  50% {
    box-shadow: 0 0 10px 3px rgba(0, 255, 132, 0.8);
  }
  100% {
    box-shadow: 0 0 0 3px rgba(255, 0, 0, 0.0);
  }
}
</style>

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
        eventClick: function(info) {setEvent(info.event.id)},         
        events: eventos
      });
      calendar.render();
    });
  </script>



  <div class="row container-fluid">    
    <div class="col-md-6">
       <?php echo $table; echo $navegacion; ?>      
    </div>    
    <div class="col-md-6">
      <?php echo \App\Taller\Forms\Agenda::form(); ?>           
    </div>
    <div class="col-md-12">
      <div id="calendar"></div>
    </div>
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

  function setEvent(eventId) 
  {
    var data = 
		{
			accion:"Agenda/get",
			data:{AgeID:eventId},
			token:$("#CSRF").val()
		};
		
	  return AjaxPeticiones.request("/Dashboard/AJax/Controller.php",data,
      function(respuesta){filler(respuesta, 'agenda'); $("#agendaForma").addClass("atencion"), setTimeout(() => $("#agendaForma").removeClass("atencion"), 1000);});		
      $("#miForm").addClass("blink"), setTimeout(() => $("#miForm").removeClass("blink"), 2000);
    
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
    window.location.reload(); // Por ejemplo, recargar la página 
  }
</script>
