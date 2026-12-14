// Fictional family for exploring eight generations. IDs 1–7 remain compatible
// with the original demo, profiles, stories and documents.
(function () {
    const people=[];
    function person(id,name,sex,birth,mother=0,father=0,relation='Familiar',notes='') {
        const year=Number(birth.slice(0,4));
        const p={id,name,sex,birth,mother,father,relation,spouses:[],email:'',death:year<1940?`${year+78}-06-12`:'',place:'Jalisco, México',occupation:'',notes:notes||'Persona ficticia para explorar las ramas y relaciones de la familia.'};
        people.push(p);return p;
    }
    function couple(a,b,label='Cónyuges') { const p=people.find(p=>p.id===a),q=people.find(p=>p.id===b);p.spouses.push(b);q.spouses.push(a);p.partnerLabels??={};q.partnerLabels??={};p.partnerLabels[b]=q.partnerLabels[a]=label; }
    // Generations 1–4: the main branch and collateral branches at each level.
    person(101,'Nicolás García','Masculino','1815-02-10',0,0,'Ascendiente · 6 generaciones');
    person(102,'Carmen Salazar','Femenino','1818-07-05',0,0,'Ascendiente · 6 generaciones');couple(101,102);
    person(111,'Manuel García Salazar','Masculino','1845-03-18',102,101,'Ascendiente · 5 generaciones');
    person(112,'Luisa Mendoza','Femenino','1848-09-12');couple(111,112);
    person(113,'Pedro García Salazar','Masculino','1847-05-21',102,101);
    person(114,'Josefa Ruiz','Femenino','1850-11-07');couple(113,114);
    person(115,'Rosa García Salazar','Femenino','1852-01-19',102,101);
    person(116,'Ignacio Ponce','Masculino','1849-04-26');couple(115,116);
    person(121,'Esteban García Mendoza','Masculino','1875-06-13',112,111,'Tataratatarabuelo');
    person(122,'Isabel Navarro','Femenino','1878-02-20');couple(121,122);
    person(123,'Mercedes García Mendoza','Femenino','1878-12-04',112,111);
    person(124,'Adrián Vega','Masculino','1876-04-09');couple(123,124);
    person(125,'Julián García Mendoza','Masculino','1881-07-16',112,111);
    person(126,'Elisa Campos','Femenino','1883-08-28');couple(125,126);
    person(127,'Rafael García Ruiz','Masculino','1877-05-11',114,113);
    person(128,'Dolores León','Femenino','1880-03-23');couple(127,128);
    person(129,'María Ponce García','Femenino','1881-10-17',115,116);
    person(130,'Salvador Ríos','Masculino','1879-01-24');couple(129,130);
    person(131,'Francisco García Navarro','Masculino','1905-08-22',122,121,'Bisabuelo');
    person(132,'Teresa Molina','Femenino','1908-01-17');couple(131,132);
    person(133,'Josefina García Navarro','Femenino','1908-11-26',122,121);
    person(134,'Ricardo Medina','Masculino','1906-02-03');couple(133,134);
    person(135,'Emilio García Navarro','Masculino','1911-04-10',122,121);
    person(136,'Amalia Soto','Femenino','1913-09-20');couple(135,136);
    person(137,'Celia Vega García','Femenino','1909-06-06',123,124);
    person(138,'Tomás Gil','Masculino','1907-12-13');couple(137,138);
    person(139,'Ernesto García Campos','Masculino','1912-07-14',126,125);
    person(140,'Julia Arias','Femenino','1915-03-16');couple(139,140);
    person(141,'Arturo García León','Masculino','1908-02-25',128,127);
    person(142,'Clara Fuentes','Femenino','1910-05-18');couple(141,142);
    person(143,'Beatriz Ríos Ponce','Femenino','1911-10-06',129,130);
    person(144,'Federico Cruz','Masculino','1909-07-22');couple(143,144);
    // Generation 5: Antonio's siblings and cousins.
    person(1,'Antonio García','Masculino','1940-04-12',132,131,'Abuelo','Carpintero, creador de muebles y de los encuentros familiares.');
    people.find(p=>p.id===1).death='2019-08-21';
    person(2,'Elena Martínez','Femenino','1943-09-18',0,0,'Abuela');couple(1,2);
    person(151,'Rosa García Molina','Femenino','1937-08-09',132,131,'Tía abuela');
    person(152,'Héctor Morales','Masculino','1935-12-03');couple(151,152);
    person(153,'Manuel García Molina','Masculino','1944-02-15',132,131,'Tío abuelo');
    person(154,'Silvia Castro','Femenino','1946-07-23');couple(153,154);
    person(155,'Raúl Medina García','Masculino','1938-05-26',133,134);
    person(156,'Marina Paz','Femenino','1940-01-08');couple(155,156);
    person(157,'Cecilia García Soto','Femenino','1941-03-02',136,135);
    person(158,'Óscar Luna','Masculino','1939-11-17');couple(157,158);
    person(159,'Alberto Gil Vega','Masculino','1940-04-11',137,138);
    person(160,'Renata Solís','Femenino','1943-08-15');couple(159,160);
    person(161,'Miguel García Arias','Masculino','1944-01-04',140,139);
    person(162,'Alicia Mora','Femenino','1945-06-09');couple(161,162);
    person(163,'Vicente García Fuentes','Masculino','1939-10-20',142,141);
    person(164,'Ofelia Márquez','Femenino','1942-09-12');couple(163,164);
    person(165,'Diana Cruz Ríos','Femenino','1942-12-16',143,144);
    person(166,'Guillermo Peña','Masculino','1940-02-07');couple(165,166);
    // Generation 6: Roberto's siblings, first cousins and distant cousins.
    person(3,'Roberto García','Masculino','1967-02-10',2,1,'Padre');
    person(4,'Laura Hernández','Femenino','1970-06-23',0,0,'Madre');couple(3,4);
    person(171,'Carlos García Martínez','Masculino','1969-06-03',2,1,'Tío');
    person(172,'Gabriela Pérez','Femenino','1971-12-18');couple(171,172);
    person(173,'Patricia García Martínez','Femenino','1972-03-08',2,1,'Tía');
    person(174,'Andrés Sánchez','Masculino','1970-11-05');couple(173,174);
    const branches=[
        [175,'Fernando Morales García','Masculino',151,152,176,'Mónica Santos'],
        [177,'Daniel García Castro','Masculino',154,153,178,'Paula Núñez'],
        [179,'Samuel Medina Paz','Masculino',156,155,180,'Adriana Flores'],
        [181,'Hugo Luna García','Masculino',157,158,182,'Leticia Vázquez'],
        [183,'Eduardo Gil Solís','Masculino',160,159,184,'Irene Ortiz'],
        [185,'Pablo García Mora','Masculino',162,161,186,'Nora Ramírez'],
        [187,'Víctor García Márquez','Masculino',164,163,188,'Sandra Ávila'],
        [189,'Luis Peña Cruz','Masculino',165,166,190,'Verónica Reyes']
    ];
    branches.forEach(([id,name,sex,mother,father,spouse,partner],i)=>{person(id,name,sex,`${1965+i%6}-05-12`,mother,father);person(spouse,partner,'Femenino',`${1968+i%5}-09-16`);couple(id,spouse)});
    // Generation 7: Jorge, his siblings and first through fourth cousins.
    person(5,'Jorge García','Masculino','1994-11-05',4,3,'Yo','Punto de partida: dos hijos, de madres diferentes, y una familia de ocho generaciones.');
    person(6,'Sofía García','Femenino','1998-03-14',4,3,'Hermana');
    person(191,'Ana García Pérez','Femenino','1995-05-22',172,171,'Prima');
    person(192,'Diego García Pérez','Masculino','1999-12-11',172,171,'Primo');
    person(193,'Lucía Sánchez García','Femenino','2000-08-04',173,174,'Prima');
    person(194,'Valentina Morales Santos','Femenino','1995-02-14',176,175,'Prima de segundo grado');
    person(195,'Sebastián García Núñez','Masculino','1997-09-21',178,177,'Primo de segundo grado');
    person(196,'Natalia Medina Flores','Femenino','1996-06-25',180,179,'Prima de tercer grado');
    person(197,'Adrián Luna Vázquez','Masculino','1998-01-13',182,181,'Primo de tercer grado');
    person(198,'Isabela Gil Ortiz','Femenino','1996-04-18',184,183,'Prima de cuarto grado');
    person(199,'Rodrigo García Ramírez','Masculino','1999-07-09',186,185,'Primo de cuarto grado');
    person(200,'Elisa García Ávila','Femenino','1998-10-15',188,187,'Prima lejana');
    person(204,'Ángel Peña Reyes','Masculino','1997-03-27',190,189,'Primo lejano');
    person(201,'Valeria López','Femenino','1995-04-19',0,0,'Madre de Mateo');
    person(202,'Mariana Torres','Femenino','1992-08-27',0,0,'Madre de Emma');
    couple(5,201,'Pareja');couple(5,202,'Expareja');
    person(205,'Daniel Mendoza','Masculino','1996-01-09');couple(6,205);
    person(206,'Santiago Romero','Masculino','1993-02-06');couple(191,206);
    // Generation 8: half siblings, nieces/nephews and the next cousin generation.
    person(7,'Mateo García','Masculino','2020-10-08',201,5,'Hijo','Hijo de Jorge y Valeria; comparte padre con Emma.');
    person(203,'Emma García Torres','Femenino','2023-06-17',202,5,'Hija','Hija de Jorge y Mariana; comparte padre con Mateo.');
    person(207,'Paula Mendoza García','Femenino','2024-02-03',6,205,'Sobrina');
    person(208,'Bruno Romero García','Masculino','2021-11-14',191,206,'Hijo de prima');
    person(209,'Olivia Romero García','Femenino','2025-03-09',191,206,'Hija de prima');
    window.JauFamilyDemo={version:'extended-eight-v1',people,rootId:101,selfId:5,examples:[
        {label:'Jorge y sus dos hijos',from:5,to:7,center:5},
        {label:'Mateo y Emma · medios hermanos',from:7,to:203,center:5},
        {label:'Jorge y Carlos · tío',from:5,to:171,center:1},
        {label:'Jorge y Ana · primos hermanos',from:5,to:191,center:1},
        {label:'Jorge y Valentina · primos de segundo grado',from:5,to:194,center:131},
        {label:'Jorge y Natalia · primos de tercer grado',from:5,to:196,center:121},
        {label:'Jorge e Isabela · primos de cuarto grado',from:5,to:198,center:111},
        {label:'Jorge y Fernando · tío segundo',from:5,to:175,center:131}
    ]};
})();
