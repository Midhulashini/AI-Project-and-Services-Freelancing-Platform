CREATE DATABASE FreelancingDB;
USE FreelancingDB;

CREATE TABLE Freelancer(
    FreelancerID INT IDENTITY(1, 1) PRIMARY KEY,
    Name NVARCHAR(100) NOT NULL,
    Email NVARCHAR(150) NOT NULL UNIQUE,
    Phone NVARCHAR(20),
    Experience NVARCHAR(100) NULL,
    PortfoliURL NVARCHAR(255) NULL
 );
CREATE TABLE Client(
   ClientID INT IDENTITY(1, 1) PRIMARY KEY,
   Name NVARCHAR(100) NOT NULL,
   Email NVARCHAR(150) NOT NULL UNIQUE,
   Phone NVARCHAR(20),
   OrganizationName NVARCHAR(150) NULL
);
CREATE TABLE Admin(
   AdminID INT IDENTITY(1, 1) PRIMARY KEY NOT NULL,
   Name NVARCHAR(100) NOT NULL,
   Email NVARCHAR(150) NOT NULL
   );
CREATE TABLE AISkill(
   SkillID INT IDENTITY(1, 1) PRIMARY KEY,
   SkillName NVARCHAR(100) NOT NULL,
   Distribution NVARCHAR(255) NULL
 );
CREATE TABLE AIService(
   ServiceID INT IDENTITY(1, 1) PRIMARY KEY,
   ServiceName NVARCHAR(100) NOT NULL,
   Distribution NVARCHAR(100) NULL
);
CREATE TABLE Project(
   ProjectID INT IDENTITY(1, 1) PRIMARY KEY,
   ClientID INT NOT NULL,
   Title NVARCHAR(150) NOT NULL,
   Budget DECIMAL(10, 2),
   Status NVARCHAR(50) NOT NULL,
   Description NVARCHAR(500) NULL,
   Deadline DATE NULL,

   CONSTRAINT FK_Project_Client
   FOREIGN KEY (ClientID)
   REFERENCES Client(ClientID)
   );

USE FreelancingDB;

CREATE TABLE Proposal(
   ProposalID INT IDENTITY(1, 1) PRIMARY KEY,
   ProjectID INT NOT NULL,
   FreelancerID INT NOT NULL,
   Amount DECIMAL(10, 2) NOT NULL,
   CoverLetter NVARCHAR(1000) NULL,
   Status NVARCHAR(50) NULL,
   SubmittedDate DATE NULL,

   CONSTRAINT FK_Proposal_Project
   FOREIGN KEY (ProjectID)
   REFERENCES dbo.Project(ProjectID),

   CONSTRAINT FK_Proposal_Freelancer
   FOREIGN KEY (FreelancerID)
   REFERENCES dbo.Freelancer(FreelancerID)
   );
    
       

SELECT * FROM dbo.Project;
SELECT * FROM dbo.Freelancer;

CREATE TABLE Assignment(
   AssignmentID INT IDENTITY(1, 1) PRIMARY KEY,
   ProposalID INT NOT NULL,
   StartDate DATE NOT NULL,
   EndDate DATE NULL,
   Status NVARCHAR(50) NULL,
 
   CONSTRAINT FK_Assignment_Project
   FOREIGN KEY (ProposalID)
   REFERENCES dbo.Project(ProjectID),
);
   CREATE TABLE Payment(
   PaymentID INT IDENTITY(1, 1) PRIMARY KEY,
   AssignmentID INT NOT NULL,
   Amount DECIMAL(10, 2) NOT NULL,
   PaymentDate DATE NOT NULL,
   Status NVARCHAR(50) NOT NULL,
   PaymentMethod NVARCHAR(50) NULL,

   CONSTRAINT FK_Payment_Assignment
   FOREIGN KEY (AssignmentID)
   REFERENCES dbo.Assignment(AssignmentID)
   );
   

   CREATE TABLE Review(
   ReviewID INT IDENTITY(1, 1) PRIMARY KEY,
   AssignmentID INT NOT NULL,
   Rating INT NOT NULL,
   Comment NVARCHAR(500),
   ClientID INT NULL,
   FreelancerID INT NULL,
   ReviewDate DATE NULL,

   CONSTRAINT FK_Review_Assignment
   FOREIGN KEY (AssignmentID)
   REFERENCES dbo.Assignment(AssignmentID)
   );
   ALTER TABLE Review
   ADD CONSTRAINT FK_Review_Client
   FOREIGN KEY (ClientID)
   REFERENCES Client(ClientID);

   ALTER TABLE Review
   ADD CONSTRAINT FK_Review_Freelancer
   FOREIGN KEY (FreelancerID)
   REFERENCES Freelancer(FreelancerID);


   CREATE TABLE FreelancerSkill(
   FreelancerID INT NOT NULL,
   SkillID INT NOT NULL,

   CONSTRAINT PK_FreelancerSkill
   PRIMARY KEY (FreelancerID, SkillID),

   CONSTRAINT FK_FreelancerSkill_Freelancer
   FOREIGN KEY (FreelancerID)
   REFERENCES dbo.Freelancer(FreelancerID),

   CONSTRAINT FK_FreelancerSkill_AISkill
   FOREIGN KEY (SkillID)
   REFERENCES dbo.AISkill(SkillID)
   );

   CREATE TABLE FreelancerService(
   FreelancerID INT NOT NULL,
   ServiceID INT NOT NULL,

   CONSTRAINT PK_FreelancerService
   PRIMARY KEY (FreelancerID, ServiceID),

   CONSTRAINT FK_FreelancerService_Freelancer
   FOREIGN KEY (FreelancerID)
   REFERENCES dbo.Freelancer(FreelancerID),

   CONSTRAINT FK_FreelancerService_AIService
   FOREIGN KEY (ServiceID)
   REFERENCES dbo.AIService(ServiceID)
   );

   CREATE TABLE ProjectRequirements(
   ProjectID INT NOT NULL,
   SkillID INT NOT NULL,

   CONSTRAINT PK_ProjectRequirements
   PRIMARY KEY (ProjectID, SkillID),

   CONSTRAINT FK_ProjectRequirements_Project
   FOREIGN KEY (ProjectID)
   REFERENCES dbo.Project(ProjectID),

   CONSTRAINT FK_ProjectRequirements_AISkill
   FOREIGN KEY (SkillID)
   REFERENCES dbo.AISkill(SkillID)
   );

   USE FreelancingDB;

   SELECT * FROM dbo.Admin;

INSERT INTO  dbo.Admin(Name, Email)
VALUES
('Ravindran','ravindrans21@gamil.com'),
('Sharu', 'sharu10@gmail.com'),
('Bawa', 'bawa19@gmail.com'),
('Amara', 'amara15@gmail.com'),
('Sasmi', 'sasmi25@gmail.com'),
('Subi', 'subi29@gmail.com'),
('Muhi', 'muhi29@gmail.com'),
('Varsha', 'varsha15@gmail'),
('Lukshi', 'lukshi4@gmail.com'),
('Kavish', 'kavish30@gmail');

INSERT INTO dbo.Client(Name, Email, Phone, OrganizationName)
VALUES
('Shanu', 'shanu@gmail.com', 'Tech Solution', '0771111111'),
('Dhilakshi', 'dhilakshi@gmail.com', 'Digital World', '0772222222'),
('Rishi', 'rishi@gmail.com', 'Smart Systems', '0773333333'),
('Guru', 'guru@gmail.com', 'Code Masters', '0774444444'),
('Nivesh', 'nivesh@gmail.com', 'Cloud Lanka', '0775555555'),
('Mikkesh', 'mikkesh@gmail.com', 'Creative Lanka', '0776666666'),
('Aswini', 'ashwini@gmail.com', 'AI Future', '0777777777'),
('Dilu', 'dilu@gmail.com', 'Web Innovation', '0778888888'),
('Roshith', 'roshinth@gmail.com', 'NextGen Tech', '0779999999'),
('Yakki', 'yakki@gmail.com', 'Data Solutions', '0770000000');

SELECT * FROM dbo.Client

INSERT INTO dbo.Freelancer(Name, Email, Phone, Experience, PortfoliURL)
VALUES
('Ann', 'ann.freelancer@gmail.com', '0778899665', '3', 'https://portfolio.example.com/ann'),
('Ama', 'ama.freelancer@gmail.com', '0709746698', '2', 'https://portfolio.example.com/ama'),
('Jack', 'jack.freelancer@gmail.com', '0774242892', '1', 'https://portfolio.example.com/jack'),
('Sam', 'sam.freelancer@gmail.com', '0784267212', '1', 'https://portfolio.example.com/sam'),
('Ajay', 'ajay.freelancer@gmail.com', '0742572821', '2', 'https://portfolio.example.com/ajay'),
('Jude', 'jude.freelancer@gmail.com', '0713426528', '3', 'https://portfolio.example.com/jude'),
('Sarah', 'sarah.freelancer@gmail.com', '0712975643', '2', 'https://portfolio.example.com/sarah'),
('Fathima', 'fathima.freelancer@gmail.com', '0763298789', '4', 'https://portfolio.example.com/fathima'),
('Jullie', 'jullie.freelancer@gmail.com', '0775744900', '2', 'https://portfolio.example.com/jullie'),
('Sana', 'sana.freelancer@gmail.com', '0771778896', '6', 'https://portfolio.example.com/sana');

SELECT * FROM dbo.Freelancer

INSERT INTO dbo.AISkill(SkillName, Distribution)
VALUES
('Machine Learning', 'Beginner'),
('Deep Learning', 'Advanced'),
('Natural language Processing', 'Intermediate'),
('Computer vision', 'Advanced'),
('Data Analysis', 'Beginner'),
('Python programming', 'Intermediate'),
('Neural Networks', 'Advanced'),
('Robotics', 'Intermediate'),
('Generative AI', 'Advanced'),
('Data Visualization', 'Beginner');

SELECT * FROM dbo.AISkill

INSERT INTO dbo.AIService(ServiceName, Distribution)
VALUES
('AI chatbot Development', 'Online'),
('Image Recognition', 'Online'),
('Predictive Analytics', 'Online'),
('AI content Generation', 'Online'),
('Voice Recognition', 'Online'),
('Sentiment Analysis', 'Online'),
('Recommendation Systems', 'Online'),
('Data Automation', 'Online'),
('AI Model Development', 'Online'),
('Bussiness Intelligence', 'Online');

SELECT * FROM dbo.AIService

SELECT ClientID, Name
FROM dbo.Client;

INSERT INTO dbo.Project(ClientID, Title, Budget, Status, Description, Deadline)
VALUES
(1, 'AI Chatbot Development', 50000 , 'Open', 'Develop an AI chatbot for customer support', '2026-12-15'),
(2, 'Image Recognition System', 75000, 'Open', 'Build an image recognition application', '2026-12-25'),
(3, 'Sales Prediction Model', 60000, 'In Progress', 'Create a sales forecasting model', '2026-12-20'),
(4, 'Customer Sentiment Analysis', 50000, 'Open', 'Analyze customer feedback using AI', '2027-01-05'),
(5, 'AI content Generator', 45000, 'In Progress', 'Develop an AI content generation tool', '2027-08-15'),
(6, 'Voice Assistant Development', 70000, 'Open', 'Create an intelligent voice assistant', '2027-05-12'),
(7, 'Product Recommendation System', 65000, 'Completed', 'Build a product recommendation system', '2026-10-20'),
(8, 'Data Analysis Dashboard', 55000, 'Open', 'Develop an interactive data dashboard', '2027-01-09'),
(9, 'Fraud Detection Model', 40000, 'In Progress', 'Create an AI-based fraud detection model', '2027-02-15'),
(10, 'AI Automation System', 52000, 'Completed', 'Automate business processes using AI', '2026-11-20');

SELECT FreelancerID, Name FROM dbo.Freelancer;
SELECT SkillID, SkillName FROM dbo.AISkill;

INSERT INTO dbo.FreelancerSkill(FreelancerID, SkillID)
VALUES
(1,1),
(2,3),
(3,6),
(4,2),
(5,4),
(6,5),
(7,7),
(8,8),
(9,9),
(10,10);

SELECT * FROM dbo.FreelancerSkill;

INSERT INTO dbo.FreelancerService(FreelancerID, ServiceID)
VALUES
(1,1),
(2,2),
(3,3),
(4,4),
(5,5),
(6,6),
(7,7),
(8,8),
(9,9),
(10,10);

SELECT * FROM dbo.FreelancerService;

INSERT INTO dbo.ProjectRequirements(ProjectID, SkillID)
VALUES
(19,1),
(20,3),
(21,6),
(22,2),
(23,4),
(24,5),
(25,7),
(26,8),
(27,9),
(28,10);

SELECT FreelancerID FROM dbo.Freelancer;

INSERT INTO dbo.Proposal
(ProjectID, FreelancerID, Amount, CoverLetter, Status, SubmittedDate)
VALUES
(19, 5, 55000, 'I have experience in AI chatbot development.', 'Pending', '20261120'),
(20, 2, 75000, 'I can develop an accurate image recognition system.', 'Accepted', '20261121'),
(21, 1, 50000, 'I have experience in sales prediction models.', 'Pending', '20261122'),
(22, 8, 45000, 'I can analyze customer feedback using AI.', 'Rejected', '20261123'),
(23, 3, 70000, 'I can create an AI content generation tool.', 'Accepted', '20261124'),
(24, 6, 80000, 'I have skills in voice assistant development.', 'Pending', '20261125'),
(25, 9, 55000, 'I can build recommendation systems.', 'Accepted', '20261126'),
(26, 4, 45000, 'I can develop an interactive dashboard.', 'Pending', '20261127'),
(27, 10, 30000, 'I have experience in fraud detection.', 'Rejected', '20261128'),
(28, 7, 65000, 'I can automate business processes using AI.', 'Accepted', '20261129');

SELECT * FROM dbo.Proposal;

INSERT INTO dbo.Assignment(ProposalID, StartDate, EndDate, Status)
VALUES
(14, '20261201', '20261215', 'In Progress'),
(15, '20261202', '20261216', 'Completed'),
(16, '20261203', '20261217', 'In Progress'),
(17, '20261204', '20261218', 'Completed'),
(18, '20261205', '20261219', 'In Progress'),
(19, '20261206', '20261220', 'Completed'),
(20, '20261207', '20261221', 'In Progress'),
(21, '20261208', '20261222', 'Completed'),
(22, '20261209', '20261223', 'In Progress'),
(23, '20261210', '20261224', 'Completed');

SELECT * FROM dbo.Assignment

SELECT AssignmentID FROM dbo.Assignment;

INSERT INTO dbo.Payment(AssignmentID, Amount, PaymentDate, Status, PaymentMethod)
VALUES
(7, 45000,'20261215', 'Paid', 'Bank Transfer'),
(8, 60000,'20261216', 'Paid', 'Card'),
(9, 55000,'20261217', 'Paid', 'Bank Transfer'),
(10, 70000,'20261218', 'Paid', 'Card'),
(11, 40000,'20261219', 'Paid', 'Bank Transfer'),
(12, 50000,'20261220', 'Paid', 'Card'),
(13, 65000,'20261221', 'Paid', 'Bank Transfer'),
(14, 35000,'20261222', 'Paid', 'Card'),
(15, 55000,'20261223', 'Paid', 'Bank Transfer'),
(16, 45000,'20261224', 'Paid', 'Card');

SELECT * FROM dbo.Payment

INSERT INTO dbo.Review(AssignmentID, Rating, Comment, ClientID, FreelancerID, ReviewDate)
VALUES
(7, 5, 'Excellent work and good communication', 8, 5, '20261225'),
(8, 4, 'Good quality work', 2, 2, '20261226'),
(9, 5, 'Very professional service', 10, 1, '20261227'),
(10, 4, 'Completed the project successfully', 3, 8, '20261228'),
(11, 5, 'Delivered excellent results', 9, 3, '20261229'),
(12, 3, 'Good work with minor improvements needed', 5, 6, '20261230'),
(13, 4, 'Satisfied with the final output', 4, 9, '20261231'),
(14, 5, 'Great experience working together', 7, 4, '20261201'),
(15, 4, 'Completed the work on time', 1, 10, '20261202'),
(16, 5, 'Highly professional and reliable', 6, 7, '20261203');

SELECT * FROM dbo.Review
