CREATE DATABASE FreelancingDB;

USE FreelancingDB;


/* TABLES  */

CREATE TABLE dbo.Freelancer
(
    FreelancerID          INT IDENTITY(1,1) PRIMARY KEY,
    Name                  NVARCHAR(100) NOT NULL,
    Email                 NVARCHAR(150) NOT NULL UNIQUE,
    Phone                 NVARCHAR(20),
    Experience            NVARCHAR(100) NULL,
    PortfoliURL           NVARCHAR(255) NULL,
    AverageRating         DECIMAL(3,2) NOT NULL
                          CONSTRAINT DF_Freelancer_AverageRating DEFAULT (0.00),
    Location              NVARCHAR(150) NULL,
    ProfessionalTitle     NVARCHAR(150) NULL,
    ExperienceLevel       NVARCHAR(50)  NULL,
    HourlyRate            DECIMAL(10,2) NULL,
    Availability          NVARCHAR(50)  NULL,
    About                 NVARCHAR(1000) NULL,
    Education             NVARCHAR(150) NULL,
    Institution           NVARCHAR(150) NULL,
    PreviousCompany       NVARCHAR(150) NULL,
    ExperienceDescription NVARCHAR(1000) NULL
);

CREATE TABLE dbo.Client
(
    ClientID         INT IDENTITY(1,1) PRIMARY KEY,
    Name             NVARCHAR(100) NOT NULL,
    Email            NVARCHAR(150) NOT NULL UNIQUE,
    Phone            NVARCHAR(20),
    OrganizationName NVARCHAR(150) NULL,
    AverageRating    DECIMAL(3,2) NOT NULL
                     CONSTRAINT DF_Client_AverageRating DEFAULT (0.00)
);


CREATE TABLE dbo.Admin
(
    AdminID INT IDENTITY(1,1) PRIMARY KEY,
    Name    NVARCHAR(100) NOT NULL,
    Email   NVARCHAR(150) NOT NULL UNIQUE     
);


CREATE TABLE dbo.AISkill
(
    SkillID      INT IDENTITY(1,1) PRIMARY KEY,
    SkillName    NVARCHAR(100) NOT NULL,
    Distribution NVARCHAR(255) NULL
);


CREATE TABLE dbo.AIService
(
    ServiceID    INT IDENTITY(1,1) PRIMARY KEY,
    ServiceName  NVARCHAR(100) NOT NULL,
    Distribution NVARCHAR(100) NULL
);

CREATE TABLE dbo.Project
(
    ProjectID   INT IDENTITY(1,1) PRIMARY KEY,
    ClientID    INT NOT NULL,
    Title       NVARCHAR(150) NOT NULL,
    Budget      DECIMAL(10,2),
    Status      NVARCHAR(50) NOT NULL,
    Description NVARCHAR(500) NULL,
    Deadline    DATE NULL,
    CONSTRAINT FK_Project_Client FOREIGN KEY (ClientID) REFERENCES dbo.Client(ClientID),
    CONSTRAINT CK_Project_Budget CHECK (Budget IS NULL OR Budget > 0),
    CONSTRAINT CK_Project_Status CHECK (Status IN ('Open','In Progress','Completed','Cancelled'))
);


CREATE TABLE dbo.Proposal
(
    ProposalID    INT IDENTITY(1,1) PRIMARY KEY,
    ProjectID     INT NOT NULL,
    FreelancerID  INT NOT NULL,
    Amount        DECIMAL(10,2) NOT NULL,
    CoverLetter   NVARCHAR(1000) NULL,
    Status        NVARCHAR(50) NULL,
    SubmittedDate DATE NULL,
    CONSTRAINT FK_Proposal_Project    FOREIGN KEY (ProjectID)    REFERENCES dbo.Project(ProjectID),
    CONSTRAINT FK_Proposal_Freelancer FOREIGN KEY (FreelancerID) REFERENCES dbo.Freelancer(FreelancerID),
    CONSTRAINT CK_Proposal_Amount CHECK (Amount > 0),
    CONSTRAINT CK_Proposal_Status CHECK (Status IN ('Pending','Accepted','Rejected')),
    CONSTRAINT UQ_Proposal_ProjectFreelancer UNIQUE (ProjectID, FreelancerID)
);


CREATE TABLE dbo.Assignment
(
    AssignmentID INT IDENTITY(1,1) PRIMARY KEY,
    ProposalID   INT NOT NULL,
    StartDate    DATE NOT NULL,
    EndDate      DATE NULL,
    Status       NVARCHAR(50) NULL,
    CONSTRAINT FK_Assignment_Proposal FOREIGN KEY (ProposalID) REFERENCES dbo.Proposal(ProposalID),
    CONSTRAINT UQ_Assignment_Proposal UNIQUE (ProposalID),
    CONSTRAINT CK_Assignment_Dates  CHECK (EndDate IS NULL OR EndDate >= StartDate),
    CONSTRAINT CK_Assignment_Status CHECK (Status IN ('In Progress','Completed','Cancelled'))
);


CREATE TABLE dbo.Payment
(
    PaymentID     INT IDENTITY(1,1) PRIMARY KEY,
    AssignmentID  INT NOT NULL,
    Amount        DECIMAL(10,2) NOT NULL,
    PaymentDate   DATE NOT NULL,
    Status        NVARCHAR(50) NOT NULL,
    PaymentMethod NVARCHAR(50) NULL,
    CONSTRAINT FK_Payment_Assignment FOREIGN KEY (AssignmentID) REFERENCES dbo.Assignment(AssignmentID),
    CONSTRAINT CK_Payment_Amount CHECK (Amount > 0),
    CONSTRAINT CK_Payment_Status CHECK (Status IN ('Pending','Paid','Failed','Refunded'))
);



CREATE TABLE dbo.Review
(
    ReviewID     INT IDENTITY(1,1) PRIMARY KEY,
    AssignmentID INT NOT NULL,
    Rating       INT NOT NULL,
    Comment      NVARCHAR(500),
    ClientID     INT NULL,
    FreelancerID INT NULL,
    ReviewDate   DATE NULL,
    ReviewerRole NVARCHAR(20) NOT NULL
                 CONSTRAINT DF_Review_ReviewerRole DEFAULT ('Client'),
    CONSTRAINT FK_Review_Assignment FOREIGN KEY (AssignmentID) REFERENCES dbo.Assignment(AssignmentID),
    CONSTRAINT FK_Review_Client     FOREIGN KEY (ClientID)     REFERENCES dbo.Client(ClientID),
    CONSTRAINT FK_Review_Freelancer FOREIGN KEY (FreelancerID) REFERENCES dbo.Freelancer(FreelancerID),
    CONSTRAINT CK_Review_Rating CHECK (Rating BETWEEN 1 AND 5),
    CONSTRAINT CK_Review_Role   CHECK (ReviewerRole IN ('Client','Freelancer')),
    CONSTRAINT UQ_Review_AssignmentRole UNIQUE (AssignmentID, ReviewerRole)
);


CREATE TABLE dbo.FreelancerSkill
(
    FreelancerID     INT NOT NULL,
    SkillID          INT NOT NULL,
    ProficiencyLevel NVARCHAR(50) NULL,
    ExperienceYears  INT NULL,
    CONSTRAINT PK_FreelancerSkill PRIMARY KEY (FreelancerID, SkillID),
    CONSTRAINT FK_FreelancerSkill_Freelancer FOREIGN KEY (FreelancerID) REFERENCES dbo.Freelancer(FreelancerID),
    CONSTRAINT FK_FreelancerSkill_AISkill    FOREIGN KEY (SkillID)      REFERENCES dbo.AISkill(SkillID),
    CONSTRAINT CK_FreelancerSkill_Experience CHECK (ExperienceYears IS NULL OR ExperienceYears >= 0)
);


CREATE TABLE dbo.FreelancerService
(
    FreelancerID  INT NOT NULL,
    ServiceID     INT NOT NULL,
    ServiceTitle  NVARCHAR(150) NULL,
    Description   NVARCHAR(1000) NULL,
    StartingPrice DECIMAL(10,2) NULL,
    DeliveryDays  INT NULL,
    IsActive      BIT NOT NULL CONSTRAINT DF_FreelancerService_IsActive DEFAULT 1,
    CONSTRAINT PK_FreelancerService PRIMARY KEY (FreelancerID, ServiceID),
    CONSTRAINT FK_FreelancerService_Freelancer FOREIGN KEY (FreelancerID) REFERENCES dbo.Freelancer(FreelancerID),
    CONSTRAINT FK_FreelancerService_AIService  FOREIGN KEY (ServiceID)    REFERENCES dbo.AIService(ServiceID),
    CONSTRAINT CK_FreelancerService_Price    CHECK (StartingPrice IS NULL OR StartingPrice >= 0),
    CONSTRAINT CK_FreelancerService_Delivery CHECK (DeliveryDays IS NULL OR DeliveryDays > 0)
);


CREATE TABLE dbo.ProjectRequirements
(
    ProjectID INT NOT NULL,
    SkillID   INT NOT NULL,
    CONSTRAINT PK_ProjectRequirements PRIMARY KEY (ProjectID, SkillID),
    CONSTRAINT FK_ProjectRequirements_Project FOREIGN KEY (ProjectID) REFERENCES dbo.Project(ProjectID),
    CONSTRAINT FK_ProjectRequirements_AISkill FOREIGN KEY (SkillID)   REFERENCES dbo.AISkill(SkillID)
);


CREATE TABLE dbo.UserAccount
(
    UserID       INT IDENTITY(1,1) PRIMARY KEY,
    Email        NVARCHAR(150) NOT NULL UNIQUE,
    PasswordHash NVARCHAR(255) NOT NULL,
    Role         NVARCHAR(20)  NOT NULL,
    FreelancerID INT NULL,
    ClientID     INT NULL,
    AdminID      INT NULL,
    IsActive     BIT NOT NULL CONSTRAINT DF_UserAccount_IsActive DEFAULT 1,
    CreatedAt    DATETIME NOT NULL CONSTRAINT DF_UserAccount_CreatedAt DEFAULT GETDATE(),
    CONSTRAINT FK_User_Freelancer FOREIGN KEY (FreelancerID) REFERENCES dbo.Freelancer(FreelancerID),
    CONSTRAINT FK_User_Client     FOREIGN KEY (ClientID)     REFERENCES dbo.Client(ClientID),
    CONSTRAINT FK_User_Admin      FOREIGN KEY (AdminID)      REFERENCES dbo.Admin(AdminID),
    CONSTRAINT CK_User_Role CHECK
    (
        (Role = 'Freelancer' AND FreelancerID IS NOT NULL AND ClientID IS NULL AND AdminID IS NULL)
     OR (Role = 'Client'     AND ClientID     IS NOT NULL AND FreelancerID IS NULL AND AdminID IS NULL)
     OR (Role = 'Admin'      AND AdminID      IS NOT NULL AND FreelancerID IS NULL AND ClientID IS NULL)
    )
);



CREATE TABLE dbo.Dispute
(
    DisputeID         INT IDENTITY(1,1) PRIMARY KEY,
    SubmittedByUserID INT NOT NULL,
    AssignmentID      INT NULL,
    Subject           NVARCHAR(150)  NOT NULL,
    Description       NVARCHAR(1000) NOT NULL,
    Status            NVARCHAR(20)   NOT NULL CONSTRAINT DF_Dispute_Status DEFAULT 'Pending',
    AdminID           INT NULL,
    AdminNote         NVARCHAR(500) NULL,
    CreatedAt         DATETIME NOT NULL CONSTRAINT DF_Dispute_CreatedAt DEFAULT GETDATE(),
    ResolvedAt        DATETIME NULL,
    CONSTRAINT FK_Dispute_User       FOREIGN KEY (SubmittedByUserID) REFERENCES dbo.UserAccount(UserID),
    CONSTRAINT FK_Dispute_Assignment FOREIGN KEY (AssignmentID)      REFERENCES dbo.Assignment(AssignmentID),
    CONSTRAINT FK_Dispute_Admin      FOREIGN KEY (AdminID)           REFERENCES dbo.Admin(AdminID),
    CONSTRAINT CK_Dispute_Status CHECK (Status IN ('Pending','Investigating','Resolved','Rejected'))
);


/* INDEXES  */
CREATE INDEX IX_Project_Status            ON dbo.Project(Status);
CREATE INDEX IX_Project_ClientID          ON dbo.Project(ClientID);
CREATE INDEX IX_Project_Deadline          ON dbo.Project(Deadline);
CREATE INDEX IX_Proposal_ProjectID        ON dbo.Proposal(ProjectID);
CREATE INDEX IX_Proposal_FreelancerID     ON dbo.Proposal(FreelancerID);
CREATE INDEX IX_Proposal_Status           ON dbo.Proposal(Status);
CREATE INDEX IX_Assignment_Status         ON dbo.Assignment(Status);
CREATE INDEX IX_Payment_AssignmentID      ON dbo.Payment(AssignmentID);
CREATE INDEX IX_Payment_Status            ON dbo.Payment(Status);
CREATE INDEX IX_Review_FreelancerID       ON dbo.Review(FreelancerID);
CREATE INDEX IX_Review_ClientID           ON dbo.Review(ClientID);         
CREATE INDEX IX_FreelancerSkill_SkillID   ON dbo.FreelancerSkill(SkillID);
CREATE INDEX IX_FreelancerService_ServiceID ON dbo.FreelancerService(ServiceID);
CREATE INDEX IX_ProjectRequirements_SkillID ON dbo.ProjectRequirements(SkillID);
CREATE INDEX IX_Dispute_Status            ON dbo.Dispute(Status);          


/* SAMPLE DATA */

INSERT INTO dbo.Admin (Name, Email) VALUES
('Ravindran','ravindrans21@gmail.com'),
('Sharu','sharu10@gmail.com'),
('Bawa','bawa19@gmail.com'),
('Amara','amara15@gmail.com'),
('Sasmi','sasmi25@gmail.com'),
('Subi','subi29@gmail.com'),
('Muhi','muhi29@gmail.com'),
('Varsha','varsha15@gmail.com'),
('Lukshi','lukshi4@gmail.com'),
('Kavish','kavish30@gmail.com');


INSERT INTO dbo.Client (Name, Email, Phone, OrganizationName) VALUES
('Shanu','shanu@gmail.com','0771111111','Tech Solution'),
('Dhilakshi','dhilakshi@gmail.com','0772222222','Digital World'),
('Rishi','rishi@gmail.com','0773333333','Smart Systems'),
('Guru','guru@gmail.com','0774444444','Code Masters'),
('Nivesh','nivesh@gmail.com','0775555555','Cloud Lanka'),
('Mikkesh','mikkesh@gmail.com','0776666666','Creative Lanka'),
('Aswini','ashwini@gmail.com','0777777777','AI Future'),
('Dilu','dilu@gmail.com','0778888888','Web Innovation'),
('Roshith','roshinth@gmail.com','0779999999','NextGen Tech'),
('Yakki','yakki@gmail.com','0770000000','Data Solutions');


INSERT INTO dbo.Freelancer (Name, Email, Phone, Experience, PortfoliURL) VALUES
('Ann','ann.freelancer@gmail.com','0778899665','3','https://portfolio.example.com/ann'),
('Ama','ama.freelancer@gmail.com','0709746698','2','https://portfolio.example.com/ama'),
('Jack','jack.freelancer@gmail.com','0774242892','1','https://portfolio.example.com/jack'),
('Sam','sam.freelancer@gmail.com','0784267212','1','https://portfolio.example.com/sam'),
('Ajay','ajay.freelancer@gmail.com','0742572821','2','https://portfolio.example.com/ajay'),
('Jude','jude.freelancer@gmail.com','0713426528','3','https://portfolio.example.com/jude'),
('Sarah','sarah.freelancer@gmail.com','0712975643','2','https://portfolio.example.com/sarah'),
('Fathima','fathima.freelancer@gmail.com','0763298789','4','https://portfolio.example.com/fathima'),
('Jullie','jullie.freelancer@gmail.com','0775744900','2','https://portfolio.example.com/jullie'),
('Sana','sana.freelancer@gmail.com','0771778896','6','https://portfolio.example.com/sana');


INSERT INTO dbo.AISkill (SkillName, Distribution) VALUES
('Machine Learning','Beginner'),
('Deep Learning','Advanced'),
('Natural language Processing','Intermediate'),
('Computer vision','Advanced'),
('Data Analysis','Beginner'),
('Python programming','Intermediate'),
('Neural Networks','Advanced'),
('Robotics','Intermediate'),
('Generative AI','Advanced'),
('Data Visualization','Beginner');


INSERT INTO dbo.AIService (ServiceName, Distribution) VALUES
('AI chatbot Development','Online'),
('Image Recognition','Online'),
('Predictive Analytics','Online'),
('AI content Generation','Online'),
('Voice Recognition','Online'),
('Sentiment Analysis','Online'),
('Recommendation Systems','Online'),
('Data Automation','Online'),
('AI Model Development','Online'),
('Bussiness Intelligence','Online');


INSERT INTO dbo.Project (ClientID, Title, Budget, Status, Description, Deadline) VALUES
(1,'AI Chatbot Development',50000,'Open','Develop an AI chatbot for customer support','2026-12-15'),
(2,'Image Recognition System',75000,'Open','Build an image recognition application','2026-12-25'),
(3,'Sales Prediction Model',60000,'In Progress','Create a sales forecasting model','2026-12-20'),
(4,'Customer Sentiment Analysis',50000,'Open','Analyze customer feedback using AI','2027-01-05'),
(5,'AI content Generator',45000,'In Progress','Develop an AI content generation tool','2027-08-15'),
(6,'Voice Assistant Development',70000,'Open','Create an intelligent voice assistant','2027-05-12'),
(7,'Product Recommendation System',65000,'Completed','Build a product recommendation system','2026-10-20'),
(8,'Data Analysis Dashboard',55000,'Open','Develop an interactive data dashboard','2027-01-09'),
(9,'Fraud Detection Model',40000,'In Progress','Create an AI-based fraud detection model','2027-02-15'),
(10,'AI Automation System',52000,'Completed','Automate business processes using AI','2026-11-20');


INSERT INTO dbo.FreelancerSkill (FreelancerID, SkillID) VALUES
(1,1),(2,3),(3,6),(4,2),(5,4),(6,5),(7,7),(8,8),(9,9),(10,10);

INSERT INTO dbo.FreelancerService (FreelancerID, ServiceID) VALUES
(1,1),(2,2),(3,3),(4,4),(5,5),(6,6),(7,7),(8,8),(9,9),(10,10);

INSERT INTO dbo.ProjectRequirements (ProjectID, SkillID) VALUES
(1,1),(2,3),(3,6),(4,2),(5,4),(6,5),(7,7),(8,8),(9,9),(10,10);


INSERT INTO dbo.Proposal (ProjectID, FreelancerID, Amount, CoverLetter, Status, SubmittedDate) VALUES
(1,5,55000,'I have experience in AI chatbot development.','Pending','2026-11-20'),
(2,2,75000,'I can develop an accurate image recognition system.','Accepted','2026-11-21'),
(3,1,50000,'I have experience in sales prediction models.','Pending','2026-11-22'),
(4,8,45000,'I can analyze customer feedback using AI.','Rejected','2026-11-23'),
(5,3,70000,'I can create an AI content generation tool.','Accepted','2026-11-24'),
(6,6,80000,'I have skills in voice assistant development.','Pending','2026-11-25'),
(7,9,55000,'I can build recommendation systems.','Accepted','2026-11-26'),
(8,4,45000,'I can develop an interactive dashboard.','Pending','2026-11-27'),
(9,10,30000,'I have experience in fraud detection.','Rejected','2026-11-28'),
(10,7,65000,'I can automate business processes using AI.','Accepted','2026-11-29');


INSERT INTO dbo.Assignment (ProposalID, StartDate, EndDate, Status) VALUES
(2,'2026-12-01',NULL,'In Progress'),
(5,'2026-12-02','2026-12-16','Completed'),
(7,'2026-12-03',NULL,'In Progress'),
(10,'2026-12-04','2026-12-18','Completed');


INSERT INTO dbo.Payment (AssignmentID, Amount, PaymentDate, Status, PaymentMethod) VALUES
(1,75000,'2026-12-15','Paid','Bank Transfer'),
(2,70000,'2026-12-16','Paid','Card'),
(3,55000,'2026-12-17','Paid','Bank Transfer'),
(4,65000,'2026-12-18','Paid','Card');


INSERT INTO dbo.Review (AssignmentID, Rating, Comment, ClientID, FreelancerID, ReviewDate, ReviewerRole) VALUES
(1,5,'Excellent work and good communication',2,2,'2026-12-25','Client'),
(2,4,'Good quality work',5,3,'2026-12-26','Client'),
(3,5,'Very professional service',7,9,'2026-12-27','Client'),
(4,4,'Completed the project successfully',10,7,'2026-12-28','Client');


/*  TRIGGERS  */

CREATE OR ALTER TRIGGER dbo.trg_UpdateProjectStatus
ON dbo.Assignment
AFTER INSERT, UPDATE
AS
BEGIN
    SET NOCOUNT ON;

    ;WITH AffectedProjects AS
    (
        SELECT DISTINCT p.ProjectID
        FROM inserted i
        INNER JOIN dbo.Proposal pr ON pr.ProposalID = i.ProposalID
        INNER JOIN dbo.Project  p  ON p.ProjectID  = pr.ProjectID
    )
    UPDATE p
    SET Status =
        CASE
            WHEN EXISTS (SELECT 1 FROM dbo.Proposal pr
                         INNER JOIN dbo.Assignment a ON a.ProposalID = pr.ProposalID
                         WHERE pr.ProjectID = p.ProjectID AND a.Status = 'In Progress')
                THEN 'In Progress'
            WHEN EXISTS (SELECT 1 FROM dbo.Proposal pr
                         INNER JOIN dbo.Assignment a ON a.ProposalID = pr.ProposalID
                         WHERE pr.ProjectID = p.ProjectID)
             AND NOT EXISTS (SELECT 1 FROM dbo.Proposal pr
                         INNER JOIN dbo.Assignment a ON a.ProposalID = pr.ProposalID
                         WHERE pr.ProjectID = p.ProjectID AND a.Status <> 'Completed')
                THEN 'Completed'
            ELSE p.Status
        END
    FROM dbo.Project p
    INNER JOIN AffectedProjects ap ON ap.ProjectID = p.ProjectID;
END;



CREATE OR ALTER TRIGGER dbo.trg_UpdateFreelancerRating
ON dbo.Review
AFTER INSERT, UPDATE, DELETE
AS
BEGIN
    SET NOCOUNT ON;

    ;WITH AffectedFreelancers AS
    (
        SELECT FreelancerID FROM inserted WHERE FreelancerID IS NOT NULL
        UNION
        SELECT FreelancerID FROM deleted  WHERE FreelancerID IS NOT NULL
    )
    UPDATE f
    SET f.AverageRating = ISNULL((SELECT AVG(CAST(r.Rating AS DECIMAL(5,2)))
                                  FROM dbo.Review r
                                  WHERE r.FreelancerID = f.FreelancerID
                                    AND r.ReviewerRole = 'Client'), 0.00)
    FROM dbo.Freelancer f
    INNER JOIN AffectedFreelancers af ON af.FreelancerID = f.FreelancerID;
END;



CREATE OR ALTER TRIGGER dbo.trg_UpdateClientRating
ON dbo.Review
AFTER INSERT, UPDATE, DELETE
AS
BEGIN
    SET NOCOUNT ON;

    ;WITH AffectedClients AS
    (
        SELECT ClientID FROM inserted WHERE ClientID IS NOT NULL
        UNION
        SELECT ClientID FROM deleted  WHERE ClientID IS NOT NULL
    )
    UPDATE c
    SET c.AverageRating = ISNULL((SELECT AVG(CAST(r.Rating AS DECIMAL(5,2)))
                                  FROM dbo.Review r
                                  WHERE r.ClientID = c.ClientID
                                    AND r.ReviewerRole = 'Freelancer'), 0.00)
    FROM dbo.Client c
    INNER JOIN AffectedClients ac ON ac.ClientID = c.ClientID;
END;


/* FUNCTIONS  */
CREATE OR ALTER FUNCTION dbo.fn_CalculateProjectFee (@Budget DECIMAL(10,2))
RETURNS DECIMAL(10,2)
AS
BEGIN
    RETURN @Budget + (@Budget * 0.10);      
END;


CREATE OR ALTER FUNCTION dbo.fn_GetFreelancerProjectCount (@FreelancerID INT)
RETURNS INT
AS
BEGIN
    DECLARE @ProjectCount INT;

    SELECT @ProjectCount = COUNT(a.AssignmentID)
    FROM dbo.Assignment a
    INNER JOIN dbo.Proposal p ON a.ProposalID = p.ProposalID
    WHERE p.FreelancerID = @FreelancerID;

    RETURN ISNULL(@ProjectCount, 0);
END;


/*  VIEWS  */
CREATE OR ALTER VIEW dbo.vw_FreelancerSummary
AS
SELECT
    f.FreelancerID,
    f.Name,
    f.Experience,
    f.AverageRating,
    dbo.fn_GetFreelancerProjectCount(f.FreelancerID) AS TotalProjects
FROM dbo.Freelancer f;


CREATE OR ALTER VIEW dbo.vw_ClientPaymentSummary
AS
SELECT
    c.ClientID,
    c.Name AS ClientName,
    c.OrganizationName,
    COUNT(CASE WHEN p.Status = 'Paid' THEN p.PaymentID END) AS TotalPaidPayments,
    ISNULL(SUM(CASE WHEN p.Status = 'Paid' THEN p.Amount ELSE 0 END), 0) AS TotalPaidAmount
FROM dbo.Client c
LEFT JOIN dbo.Project    pr  ON pr.ClientID    = c.ClientID
LEFT JOIN dbo.Proposal   pro ON pro.ProjectID  = pr.ProjectID
LEFT JOIN dbo.Assignment a   ON a.ProposalID   = pro.ProposalID
LEFT JOIN dbo.Payment    p   ON p.AssignmentID = a.AssignmentID
GROUP BY c.ClientID, c.Name, c.OrganizationName;


CREATE OR ALTER VIEW dbo.vw_ProjectOverview
AS
SELECT
    p.ProjectID, p.Title, p.Budget, p.Status, p.Deadline,
    c.ClientID, c.Name AS ClientName, c.OrganizationName,
    COUNT(DISTINCT pr.ProposalID)   AS TotalProposals,
    COUNT(DISTINCT a.AssignmentID)  AS TotalAssignments
FROM dbo.Project p
INNER JOIN dbo.Client c    ON c.ClientID   = p.ClientID
LEFT  JOIN dbo.Proposal pr ON pr.ProjectID = p.ProjectID
LEFT  JOIN dbo.Assignment a ON a.ProposalID = pr.ProposalID
GROUP BY p.ProjectID, p.Title, p.Budget, p.Status, p.Deadline,
         c.ClientID, c.Name, c.OrganizationName;


/*  PROCEDURES */
CREATE OR ALTER PROCEDURE dbo.sp_RegisterProject
    @ClientID    INT,
    @Title       NVARCHAR(150),
    @Budget      DECIMAL(10,2),
    @Description NVARCHAR(500),
    @Deadline    DATE
AS
BEGIN
    SET NOCOUNT ON;

    IF NOT EXISTS (SELECT 1 FROM dbo.Client WHERE ClientID = @ClientID)
        THROW 50001, 'Client does not exist.', 1;

    IF @Budget <= 0
        THROW 50002, 'Budget must be greater than zero.', 1;

    IF NULLIF(LTRIM(RTRIM(@Title)), '') IS NULL
        THROW 50003, 'Project title is required.', 1;

    INSERT INTO dbo.Project (ClientID, Title, Budget, Status, Description, Deadline)
    VALUES (@ClientID, @Title, @Budget, 'Open', @Description, @Deadline);

    SELECT CAST(SCOPE_IDENTITY() AS INT) AS NewProjectID;
END;


CREATE OR ALTER PROCEDURE dbo.sp_GetFreelancersBySkill
    @SkillID INT
AS
BEGIN
    SET NOCOUNT ON;

    IF NOT EXISTS (SELECT 1 FROM dbo.AISkill WHERE SkillID = @SkillID)
        THROW 50004, 'Skill does not exist.', 1;

    SELECT f.FreelancerID, f.Name, f.Email, f.Phone, f.Experience, f.PortfoliURL,
           f.AverageRating, s.SkillName, fs.ProficiencyLevel, fs.ExperienceYears
    FROM dbo.Freelancer f
    INNER JOIN dbo.FreelancerSkill fs ON fs.FreelancerID = f.FreelancerID
    INNER JOIN dbo.AISkill s          ON s.SkillID       = fs.SkillID
    WHERE s.SkillID = @SkillID
    ORDER BY f.AverageRating DESC;
END;


/*  RECALCULATE RATINGS (seed data) */
UPDATE f SET AverageRating = ISNULL((SELECT AVG(CAST(r.Rating AS DECIMAL(5,2)))
        FROM dbo.Review r WHERE r.FreelancerID = f.FreelancerID AND r.ReviewerRole = 'Client'), 0.00)
FROM dbo.Freelancer f;
UPDATE c SET AverageRating = ISNULL((SELECT AVG(CAST(r.Rating AS DECIMAL(5,2)))
        FROM dbo.Review r WHERE r.ClientID = c.ClientID AND r.ReviewerRole = 'Freelancer'), 0.00)
FROM dbo.Client c;


/*  QUICK CHECKS  */
SELECT COUNT(*) AS Freelancers FROM dbo.Freelancer;
SELECT COUNT(*) AS Clients     FROM dbo.Client;
SELECT * FROM dbo.vw_FreelancerSummary;
SELECT * FROM dbo.vw_ClientPaymentSummary;
SELECT * FROM dbo.vw_ProjectOverview;
SELECT dbo.fn_CalculateProjectFee(50000) AS Calculated_TotalFee;
EXEC dbo.sp_GetFreelancersBySkill @SkillID = 1;




