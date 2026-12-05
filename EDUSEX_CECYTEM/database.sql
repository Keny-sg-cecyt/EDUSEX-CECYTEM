CREATE DATABASE IF NOT EXISTS edusex_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE edusex_db;
CREATE TABLE users(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(120) NOT NULL,email VARCHAR(190) NOT NULL UNIQUE,username VARCHAR(50) NOT NULL UNIQUE,password_hash VARCHAR(255) NOT NULL,role ENUM('user','admin') NOT NULL DEFAULT 'user',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE content(id INT AUTO_INCREMENT PRIMARY KEY,slug VARCHAR(80) UNIQUE,title VARCHAR(180),body MEDIUMTEXT);
CREATE TABLE faqs(id INT AUTO_INCREMENT PRIMARY KEY,question VARCHAR(255),answer TEXT,active TINYINT DEFAULT 1);
CREATE TABLE quiz_questions(id INT AUTO_INCREMENT PRIMARY KEY,question TEXT,option_a VARCHAR(255),option_b VARCHAR(255),option_c VARCHAR(255),correct_option CHAR(1));
CREATE TABLE quiz_results(id INT AUTO_INCREMENT PRIMARY KEY,user_id INT,score INT,total INT,answers_json MEDIUMTEXT,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE);
INSERT INTO content(slug,title,body) VALUES
('purpose','Propósito de EduSex','EduSex es un espacio educativo para promover información clara, respetuosa y basada en evidencia sobre salud sexual y reproductiva, prevención del embarazo adolescente, toma de decisiones informadas y acceso a servicios de orientación.'),
('que-es','¿Qué es el embarazo adolescente?','Es el embarazo que ocurre durante la adolescencia. Se relaciona con factores sociales, económicos, educativos y de acceso a servicios. La educación integral y el acompañamiento respetuoso ayudan a prevenir riesgos y ampliar oportunidades.'),
('methods','Métodos anticonceptivos','Existen métodos de barrera, hormonales, intrauterinos y permanentes. El condón ayuda a reducir el riesgo de infecciones de transmisión sexual y embarazo. La elección debe consultarse con personal de salud.'),
('campaigns','Campañas realizadas','Registra aquí campañas, fechas, actividades y materiales autorizados del plantel.'),
('developers','Desarrolladores','Proyecto educativo de estudiantes de CECyTEM Plantel Villa Victoria. Agrega nombres y funciones con autorización.'),
('normativa','Normativa e institucional','Consulta fuentes oficiales y lineamientos vigentes de salud, educación y derechos. Verifica la versión actualizada de las normas.'),
('myths','Mitos y realidades','Mito: hablar de anticoncepción promueve riesgos. Realidad: la educación integral brinda herramientas para decisiones informadas. Mito: todos los métodos protegen contra ITS. Realidad: el condón también ayuda a reducir el riesgo de ITS.'),
('centers','Centros de atención','Acude a un centro de salud, unidad médica o servicio amigable para adolescentes. Confirma horarios y servicios directamente con la institución.'),
('stats','Estadísticas de México e impacto','Agrega cifras verificadas y fechadas de INEGI, CONAPO y Secretaría de Salud. Incluye año, indicador, población y enlace de la fuente.'),
('impact','Impacto','La prevención y educación pueden contribuir a la continuidad escolar, bienestar, autonomía y ejercicio informado de derechos.');

INSERT INTO faqs(question,answer) VALUES
('¿Qué es la salud sexual?','Es bienestar físico, emocional y social relacionado con la sexualidad, con respeto a derechos y sin violencia ni discriminación.'),
('¿Qué es la salud reproductiva?','Es bienestar relacionado con el sistema reproductivo y decisiones informadas y voluntarias.'),
('¿Qué es el embarazo adolescente?','Es un embarazo que ocurre durante la adolescencia.'),
('¿Cómo prevenir un embarazo no planeado?','Con educación integral, acceso a anticonceptivos, orientación profesional y decisiones informadas.'),
('¿Qué es un método anticonceptivo?','Es un método o dispositivo que ayuda a prevenir el embarazo.'),
('¿Qué es el condón externo?','Es un método de barrera que ayuda a prevenir embarazos y reduce el riesgo de muchas ITS.'),
('¿Qué es el condón interno?','Es un método de barrera que se coloca dentro de la vagina y ayuda a prevenir embarazo y reducir el riesgo de ITS.'),
('¿Qué son los métodos hormonales?','Son métodos que utilizan hormonas para prevenir el embarazo y requieren orientación sobre su uso.'),
('¿Qué es el implante?','Es un pequeño dispositivo colocado bajo la piel por personal capacitado que libera hormona.'),
('¿Qué es el DIU?','Es un dispositivo intrauterino que coloca personal de salud; existen tipos de cobre y hormonales.'),
('¿El condón protege contra todas las ITS?','Reduce el riesgo de muchas ITS, pero no ofrece protección absoluta contra todas.'),
('¿Qué son las ITS?','Son infecciones que pueden transmitirse principalmente por contacto sexual.'),
('¿Puedo pedir orientación si soy adolescente?','Sí. Puedes acudir a servicios de salud y solicitar información respetuosa y confidencial conforme a las normas aplicables.'),
('¿Los anticonceptivos causan infertilidad?','Los métodos anticonceptivos reversibles no causan infertilidad permanente.'),
('¿La primera relación sexual puede causar embarazo?','Sí, puede ocurrir un embarazo si hay exposición a espermatozoides y no se utiliza un método eficaz.'),
('¿El ciclo menstrual siempre dura 28 días?','No. La duración varía entre personas y puede cambiar de un ciclo a otro.'),
('¿Qué es la menstruación?','Es el sangrado que forma parte del ciclo menstrual cuando no ocurre un embarazo.'),
('¿Qué es la ovulación?','Es la liberación de un óvulo desde el ovario.'),
('¿Qué es consentimiento?','Es un acuerdo libre, informado, específico y reversible; nadie debe ser presionado.'),
('¿Se puede retirar el consentimiento?','Sí. Se puede cambiar de opinión en cualquier momento.'),
('¿Qué hago si alguien me presiona?','Busca apoyo de una persona adulta de confianza o un servicio profesional.'),
('¿Qué es violencia sexual?','Es cualquier acto sexual impuesto o sin consentimiento.'),
('¿Dónde recibir orientación?','En centros de salud y servicios amigables para adolescentes; confirma los servicios disponibles.'),
('¿Qué es anticoncepción de emergencia?','Es una opción para reducir la posibilidad de embarazo después de una relación sin protección o falla del método; busca orientación pronta.'),
('¿La anticoncepción de emergencia protege contra ITS?','No. No protege contra infecciones de transmisión sexual.'),
('¿Qué hago si falla un condón?','Busca orientación médica o farmacéutica cuanto antes para conocer opciones.'),
('¿Todos los métodos son adecuados para todos?','No. La elección depende de la salud, preferencias y necesidades individuales.'),
('¿Qué es doble protección?','Es usar condón junto con otro método para reducir riesgo de embarazo e ITS.'),
('¿Qué es planificación familiar?','Es el derecho a decidir libremente si tener hijos, cuándo y cuántos.'),
('¿Qué es educación integral en sexualidad?','Es educación adecuada a la edad sobre cuerpo, relaciones, derechos, bienestar y prevención.'),
('¿Hablar de sexualidad fomenta riesgos?','La educación integral ayuda a desarrollar conocimientos y habilidades para decisiones responsables.'),
('¿Qué es un servicio amigable?','Es un servicio de salud con atención y orientación adecuada para adolescentes.'),
('¿La apariencia permite saber si alguien tiene una ITS?','No. Muchas ITS pueden no presentar síntomas; las pruebas médicas son importantes.'),
('¿Qué es una prueba de ITS?','Es un examen realizado por personal de salud para detectar una infección.'),
('¿Puedo acudir acompañado?','Sí, puedes buscar apoyo de alguien de confianza y preguntar por la confidencialidad.'),
('¿Qué es privacidad de datos?','Es proteger información personal contra usos o divulgaciones no autorizadas.'),
('¿Por qué no compartir contraseña?','Porque protege tu cuenta y la información personal que contiene.'),
('¿Qué hago si olvido mi contraseña?','Solicita ayuda al administrador; una versión pública debe habilitar recuperación segura.'),
('¿Qué es un mito sobre anticoncepción?','Es una creencia no respaldada por evidencia que puede generar desinformación.'),
('¿Por qué consultar fuentes oficiales?','Ofrecen información verificable, actualizada y respaldada por instituciones.'),
('¿Qué instituciones publican estadísticas en México?','INEGI, CONAPO y dependencias de salud publican indicadores y estudios relacionados.'),
('¿Qué es tasa de fecundidad adolescente?','Es un indicador de nacimientos por cada mil mujeres de un grupo de edad durante un periodo.'),
('¿Por qué importa el año de una estadística?','Porque los indicadores cambian y deben interpretarse según su periodo.'),
('¿Qué impacto puede tener un embarazo adolescente?','Puede implicar retos de salud, educación, economía y bienestar; cada situación es distinta.'),
('¿Una persona embarazada debe ser discriminada?','No. Toda persona merece respeto, apoyo y acceso a educación y salud.'),
('¿Qué es una decisión informada?','Es una decisión tomada con información confiable, comprensión de opciones y libertad.'),
('¿Qué hago si tengo una duda personal de salud?','Consulta a personal de salud calificado; un sitio educativo no sustituye una consulta.'),
('¿El chatbot reemplaza a un médico?','No. Ofrece orientación general y debe complementarse con atención profesional.'),
('¿Cómo verificar una campaña escolar?','Revisa fecha, institución responsable, objetivos, materiales y evidencia de la actividad.'),
('¿Cómo puedo aprender más?','Consulta fuentes oficiales de salud y educación y solicita orientación en un servicio de salud.');

INSERT INTO quiz_questions(question,option_a,option_b,option_c,correct_option) VALUES
('¿Qué método ayuda a reducir el riesgo de ITS y embarazo?','Condón','Implante','DIU','A'),
('¿Quién orienta sobre métodos?','Redes sociales','Personal de salud','Desconocidos','B'),
('¿Qué significa consentimiento?','Acuerdo libre y reversible','Presión','Silencio','A'),
('¿Las estadísticas deben incluir año y fuente?','No','Solo a veces','Sí','C'),
('¿El chatbot sustituye consulta médica?','Sí','No','Siempre','B');
